```bash
bin/console agent:chat
```

It needs an interactive terminal: with Docker, `docker exec -it`. Say hello, and it answers with the model
you connected. "The model credential was rejected" means the key is missing or wrong.

Then open the shop: a launcher shows in the corner. In `dev`, Symfony's debug toolbar can cover it: close
the toolbar. Something's missing? See [Troubleshooting](/operations/troubleshooting.md).
