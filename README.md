# Contao Home Assistant Bundle

Provides selected data of a [Contao](https://contao.org) website to [Home Assistant](https://www.home-assistant.io).

> **Early development:** There is no release yet, and the package is not available on Packagist or in the Contao Manager. The installation described below will work once it is published.

The counterpart in Home Assistant is the integration [ha-contao](https://github.com/do-while/ha-contao).

## Features

- Number of active members for each shared member group
- Number of active subscribers for each shared newsletter channel (with the newsletter bundle)
- Number of submissions and time of the last submission for each shared form
- Your own counters for any database column, defined in the configuration
- Optionally the versions of PHP, the database and Contao
- Optionally the status of Contao: last cron run, maintenance mode, unpublished comments
- Optionally the status of the database: size, connections, running queries
- Optionally the load of the server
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

### 2. Share member groups, newsletter channels and forms

In the Contao back end, edit a member group, a newsletter channel or a form, tick **Share with Home Assistant** in the section *Home Assistant* and save. Nothing is shared by default.

For a newsletter channel the active recipients are counted, which are the ones Contao sends the newsletter to.

For a form every successfully processed submission is counted from the time the form is shared. Nothing of the submitted content is stored or transferred. The back end shows the counters in the form settings. They are not part of the versions of a form, and a copied form starts at zero.

### 3. System status (optional)

In the Contao back end, open the system settings and select the areas you want to share under **Share system status** in the section *Home Assistant*. Nothing is shared by default.

| Area | Content |
|---|---|
| Versions | Versions of PHP (as used by the web server), the database and Contao |
| Contao | Time of the last cron run, whether the maintenance mode is active for at least one website root, and the number of unpublished comments (only with the comments bundle) |
| Database | Size of the database of this installation, open and maximum connections, running queries (including the one of this request) |
| Server | Load average of the last 1, 5 and 15 minutes, not available on Windows |

Connections, running queries and the load describe the whole server, which on shared hosting includes other customers.

Every value is read on its own. A value which is not available, for example because your host does not allow to read it, is left out; a block without any value is left out completely. This is not written to the log, as it would create an entry with every request.

The maintenance mode reported here is the one of the website roots. While the maintenance mode of the whole installation (Contao Manager) is active, the interface answers with `503`.

How current the last cron run is depends on your cron setup. With a cron job which runs every minute on the command line it is only a few minutes old at most. If the cron is only triggered by visits of the website, it can be an hour old or more.

### 4. Only for copied installations

Home Assistant tells websites apart by a random identifier which the bundle creates on the first request and stores in the database. If one installation is a copy of another including its database, for example a staging and a live website, both have the same identifier and only one of them can be added. In this case set a different one in `.env.local` of the copy:

```
HOME_ASSISTANT_INSTANCE_ID=my-staging-website
```

Set it before adding the website to Home Assistant. If you change the identifier of a website which has already been added, remove it there and add it again.

## Your own counters

Additional values of your installation can be counted without programming. Define them in `config/config.yaml` in the root directory of your Contao installation:

```yaml
contao_home_assistant:
    counters:
        female_members:                 # unique key
            label: Female members       # name in Home Assistant
            table: tl_member            # database table
            column: gender              # column of the table
            value: female               # value to count
        members_with_login:
            label: Members with login
            table: tl_member
            column: login               # without value: every record in which the column is set
```

Rebuild the application cache after every change.

| Option | Required | Meaning |
|---|---|---|
| `label` | yes | Name of the counter |
| `table` | yes | Database table |
| `column` | yes | Column of this table |
| `value` | no | Counts records which have exactly this value, or contain it in a multiple selection. Upper and lower case matter. Without `value`, records are counted in which the column is neither empty nor `0`. |
| `separator` | no | For columns which hold several values as text, for example `','`. Lists stored by Contao and JSON lists are recognised without it. |
| `active_only` | no | Default `true` |

With `active_only`, only active records are counted, depending on which of these columns the table has: `disable` (not set), `published` (set), `start` and `stop` (current time within the period, as Unix timestamps). Set it to `false` to count all records, or if your table uses these column names differently.

A counter whose table or column does not exist is left out, without an entry in the log. Check the spelling if a counter is missing. Only label and number are transferred. Be aware that a very small number can reveal something about individual persons.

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
    },
    "newsletters": {
        "1": { "name": "Monthly news", "subscribers": 120 }
    },
    "forms": {
        "1": { "name": "Contact", "submissions": 7, "last_submission": "2026-11-28T09:42:00+01:00" }
    },
    "counters": {
        "female_members": { "name": "Female members", "count": 23 }
    },
    "system": {
        "versions": { "php": "8.4.0", "database": "10.11.6-MariaDB", "contao": "5.7.0" },
        "contao": { "maintenance": false, "last_cron": "2026-11-28T10:15:00+01:00", "unpublished_comments": 0 },
        "database": { "size_bytes": 12582912, "connections": 3, "max_connections": 151, "running_queries": 1 },
        "server": { "load_1": 0.42, "load_5": 0.35, "load_15": 0.3 }
    }
}
```

| Field | Meaning |
|---|---|
| `api_version` | Version of this interface |
| `instance_id` | Identifier of the installation: `HOME_ASSISTANT_INSTANCE_ID` if set, otherwise a random value stored in the database |
| `contao_version` | Installed Contao version |
| `member_groups` | Shared and active groups, indexed by group ID |
| `newsletters` | Shared newsletter channels, indexed by channel ID, empty without the newsletter bundle |
| `forms` | Shared forms, indexed by form ID; `last_submission` is missing as long as nothing has been submitted |
| `counters` | Your own counters, indexed by their key |
| `system` | Shared blocks of the system status, empty if none is shared |

| Status | Meaning |
|---|---|
| `200` | Success |
| `401` | Token missing or wrong |
| `404` with `not_configured` | No token set, the interface is switched off |

## Security and privacy

- Transferred are the IDs, names and member counts of shared groups, the same for shared newsletter channels (no e-mail addresses), the names and submission counters of shared forms (no content), the Contao version, the installation identifier and the shared blocks of the system status.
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
| `newsletters` is empty | No channel is shared, or the database has not been updated |
| `500`, error mentioning `haShare` or `tl_home_assistant` | The database has not been updated |
| `500` after updating the bundle | The application cache is outdated |

## License

[LGPL-3.0-or-later](LICENSE)
