// Test application entrypoint. It starts the widget on its own Stimulus app, so it runs whether
// or not the application merges plugin controllers. A store registers it through its own
// controllers.json and stylesheet, as the README explains.
import { Application } from '@hotwired/stimulus';
import AgentChatController from './controllers/agent_chat_controller.js';
import './styles/agent-chat.scss';

Application.start().register('agent-chat', AgentChatController);
