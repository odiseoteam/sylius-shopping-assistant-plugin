<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Command;

use Odiseo\AiAgentBundle\Agent\AgentLoop;
use Odiseo\AiAgentBundle\Agent\Transcript;
use Odiseo\AiAgentBundle\Provider\AuthenticationException;
use Odiseo\AiAgentBundle\Session\SessionStore;
use Odiseo\AiAgentBundle\Streaming\AgentEvent;
use Odiseo\AiAgentBundle\Streaming\EventType;
use Odiseo\SyliusShoppingAssistantPlugin\Session\AgentSessionResolver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Consola de texto sobre el mismo loop que corre la ruta de chat, para probar el agente sin el
 * navegador. Cada evento `ui` se imprime como componente y payload: es lo que el frontend
 * renderiza, leído como datos.
 *
 * El carrito y el cliente de Sylius viven en la sesión PHP, así que la consola empuja un
 * request con una sesión en memoria: el invitado de la consola tiene su carrito mientras dura
 * la corrida.
 */
#[AsCommand(name: 'agent:chat', description: 'Chat with the shopping assistant from the terminal')]
final class ChatCommand extends Command
{
    public function __construct(
        private readonly AgentLoop $agent,
        private readonly SessionStore $sessions,
        private readonly AgentSessionResolver $resolver,
        private readonly RequestStack $requestStack,
        private readonly string $shopHost,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('principal', null, InputOption::VALUE_REQUIRED, 'Subject the memory is filed under', 'console-dev');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $request = Request::create('https://'.$this->shopHost.'/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->requestStack->push($request);

        $record = $this->sessions->start((string) $input->getOption('principal'));
        $session = $this->resolver->context($record);

        $io->writeln(\sprintf('Session %s. Ctrl-D to quit.', $record->sessionId));

        while (true) {
            $output->write("\n> ");
            $line = fgets(\STDIN);
            if (false === $line) {
                break;
            }

            $message = trim($line);
            if ('' === $message) {
                continue;
            }

            $record->messages[] = Transcript::userTurn($message, $record->pendingAppEvents, 'Lo que pasó en la tienda');
            $record->pendingAppEvents = [];

            try {
                foreach ($this->agent->streamTurn($record->messages, $session, $record->state) as $event) {
                    $this->render($output, $event);
                }
            } catch (AuthenticationException $failed) {
                $io->error('The model credential was rejected: '.$failed->getMessage());

                return Command::FAILURE;
            } catch (\Throwable $failed) {
                $io->error('Turn failed: '.$failed->getMessage());
                continue;
            }

            $this->agent->updateMemory($record->messages, $session);
            $this->sessions->save($record);
        }

        return Command::SUCCESS;
    }

    private function render(OutputInterface $output, AgentEvent $event): void
    {
        $data = $event->data;

        switch ($event->type) {
            case EventType::TextDelta:
                $output->write($data['text']);
                break;
            case EventType::ToolCall:
                $output->writeln(\sprintf("\n  · %s%s", $data['tool'], isset($data['label']) ? ' — '.$data['label'] : ''));
                break;
            case EventType::ToolResult:
                if ('ok' !== $data['status']) {
                    $output->writeln(\sprintf('  ! %s: %s', $data['tool'], $data['reason'] ?? 'error'));
                }
                break;
            case EventType::Ui:
                $output->writeln(\sprintf("\n[%s]\n%s", $data['component'], json_encode($data['payload'], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES)));
                break;
            case EventType::UiPartial:
                break;
            case EventType::Progress:
                $output->writeln("\n  … ".$data['message']);
                break;
            case EventType::StateUpdate:
                $output->writeln(\sprintf("\n[state:%s] %s", $data['key'], json_encode($data['value'], \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES)));
                break;
            case EventType::Error:
                $output->writeln("\n[error] ".$data['message']);
                break;
            case EventType::TurnComplete:
                $output->writeln(\sprintf("\n(%d ms · %s)", $data['elapsed_ms'], json_encode($data['usage'])));
                break;
        }
    }
}
