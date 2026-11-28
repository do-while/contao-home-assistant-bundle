# Contao Home Assistant Bundle

Provides selected data of a [Contao](https://contao.org) website to [Home Assistant](https://www.home-assistant.io).

> **Early development:** There is no release yet, and the package is not available on Packagist or in the Contao Manager. The installation described below will work once it is published.

The counterpart in Home Assistant is the integration [ha-contao](https://github.com/do-while/ha-contao).

## Features

- Number of active members for each shared member group
- Read-only interface, protected by a token
- No personal data of your members is transferred

Home Assistant always initiates the connection. The website needs no access to your home network.

## Requirements

- Contao 5.7 or a later 5.x version
- HTTPS for any website reachable from the internet

## Installation

Search for `do-while/contao-home-assistant-bundle` in the Contao Manager, or use Composer:

```bash
composer require do-while/contao-home-assistant-bundle
```

Then update the database, either in the Contao Manager or on the command line:

```bash
vendor/bin/contao-console contao:migrate
```

## Configuration

### 1. Set a token

Create a long random token, for example with:

```bash
openssl rand -hex 32
```

Add it to the file `.env.local` in the root directory of your Contao installation:

```
HOME_ASSISTANT_TOKEN=your-token
```

As long as no token is set, the interface is switched off.

### 2. Share member groups

In the Contao back end, edit a member group, tick **Share with Home Assistant** in the section *Home Assistant* and save. No group is shared by default.

### 3. Only for copied installations

Home Assistant tells websites apart by a random identifier which the bundle creates on the first request and stores in the database. If one installation is a copy of another including its database, for example a staging and a live website, both have the same identifier and only one of them can be added. In this case set a different one in `.env.local` of the copy:

```
HOME_ASSISTANT_INSTANCE_ID=my-staging-website
```

Set it before adding the website to Home Assistant. If you change the identifier of a website which has already been added, remove it there and add it again.

## What counts as active

The same rule applies to groups and members: not deactivated, and the current time is within *Activate on* and *Deactivate on*, if these are set.

- Only groups which are shared **and** active are reported.
- Every active member of such a group is counted, whether or not the member is allowed to log in.

## Interface

```
GET /_homeassistant/status
Authorization: Bearer <token>
```

```json
{
    "api_version": 1,
    "instance_id": "3f9c1a7e5b2d4c8a9e0f1b6d7a3c5e21",
    "contao_version": "5.7.0",
    "member_groups": {
        "3": { "name": "Subscribers", "active": 42 }
    }
}
```

| Field | Meaning |
|---|---|
| `api_version` | Version of this interface |
| `instance_id` | Identifier of the installation: `HOME_ASSISTANT_INSTANCE_ID` if set, otherwise a random value stored in the database |
| `contao_version` | Installed Contao version |
| `member_groups` | Shared and active groups, indexed by group ID |

| Status | Meaning |
|---|---|
| `200` | Success |
| `401` | Token missing or wrong |
| `404` with `not_configured` | No token set, the interface is switched off |

## Security and privacy

- Transferred are the IDs, names and member counts of shared groups, the Contao version and the installation identifier.
- Everyone who knows the token can read this data. Keep it secret, and replace it in `.env.local` if it may have leaked.
- Without HTTPS the token is sent in plain text.

## Troubleshooting

Test the interface with:

```bash
curl -i -H "Authorization: Bearer your-token" https://www.example.org/_homeassistant/status
```

| Problem | Possible cause |
|---|---|
| `404` with an HTML page | The bundle is not installed, or the application cache is outdated |
| `404` with `not_configured` | `HOME_ASSISTANT_TOKEN` is missing, or the web server cannot read `.env.local` |
| `401` although the token is correct | The web server does not pass the `Authorization` header to PHP |
| `member_groups` is empty | No group is both shared and active |
| `500`, error mentioning `haShare` or `tl_home_assistant` | The database has not been updated |
| `500` after updating the bundle | The application cache is outdated |

## License

[LGPL-3.0-or-later](LICENSE)
