# Contao Home Assistant Bundle

Connects a [Contao](https://contao.org) website with [Home Assistant](https://www.home-assistant.io), in both directions.

## Documentation

- **[English manual](docs/MANUAL.md)**
- **[Deutsche Anleitung](docs/ANLEITUNG.md)**

The counterpart in Home Assistant is the integration [ha-contao](https://github.com/do-while/ha-contao).

## Features

**From Contao to Home Assistant**

- Number of active members for each shared member group
- Number of active subscribers for each shared newsletter channel (with the newsletter bundle)
- Number of submissions and time of the last submission for each shared form
- Your own counters for any database column, defined in the configuration
- Optionally the system status: versions, Contao, database and server load

**From Home Assistant to Contao**

- Receives selected sensor values and lists them in the back end
- Shows them with insert tags, styled with your own CSS
- Optionally updates them on the open page

Home Assistant always initiates the connection, so the website needs no access to your home network. Reading and writing use separate tokens. No personal data of your members is transferred.

## Requirements

- Contao 5.7 or a later 5.x version
- HTTPS for any website reachable from the internet

## License

[LGPL-3.0-or-later](LICENSE)
