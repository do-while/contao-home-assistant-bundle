# Contao Home Assistant Bundle: Manual

[Overview](../README.md) · [Deutsche Anleitung](ANLEITUNG.md)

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

A token needs at least 32 characters. As long as no such token is set, the interface is switched off.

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

## Receiving values from Home Assistant

Receiving is switched off until you set a second token in `.env.local`. It needs at least 32 characters and must differ from `HOME_ASSISTANT_TOKEN`. Create it in the same way as the first one.

```
HOME_ASSISTANT_WRITE_TOKEN=another-long-random-token-of-32-characters-or-more
```

Then update the database. Received values are listed in the back end module **Home Assistant** in the section *System*, where they can be viewed and deleted.

```
POST /_homeassistant/states
Authorization: Bearer <write token>
Content-Type: application/json
```

```
{
    "valid_for": 900,
    "states": [
        {
            "entity_id": "sensor.example_solar_power",
            "name": "Solar power",
            "state": "512.4",
            "unit": "W",
            "device_class": "power",
            "changed": "2026-11-28T10:15:00+01:00"
        }
    ]
}
```

- Only `entity_id` and `state` are required. Only entities of the types `sensor` and `binary_sensor` are accepted. Such an entity can still hold personal data, for example a location, so check what is selected in Home Assistant before you show it.
- `valid_for` is the time in seconds after which a value counts as outdated, from 60 to 604800, default 900.
- A request may hold up to 200 entries and 256 KB, and up to 500 entities are stored.
- With the optional list `selection` of entity IDs, all stored entities which are not in this list are deleted, with an empty list all of them. The answer then names their number in `removed`. This assumes that only one Home Assistant sends to the website.
- Texts are escaped when they are stored, so they cannot add HTML or insert tags to your website.

The answer names how many entries were stored and which were rejected. An invalid entry is named by its position in the request, starting with `#0`; an entry which does not fit because the limit is reached by its entity ID.

```
{ "accepted": 1, "rejected": [] }
```

| Status | Meaning |
|---|---|
| `200` | Request processed |
| `400` | Not a valid request |
| `401` | Token missing or wrong |
| `404` with `not_configured` | No write token of at least 32 characters, or the same as the read token |
| `413` | Request too large |

### Showing the values on the website

| Insert tag | Output |
|---|---|
| `{{ha::sensor.example_solar_power}}` | Value and unit, for example `512.4 W` |
| `{{ha::sensor.example_solar_power::value}}` | Value without unit |
| `{{ha::sensor.example_solar_power::raw}}` | Value as received, without markup and formatting, for example `512.4`, or `on` for a binary sensor |
| `{{ha::sensor.example_solar_power::unit}}` | Unit |
| `{{ha::sensor.example_solar_power::name}}` | Display name |

The first two tags wrap their output in a `span`, so that you decide with CSS how it looks; raw value, unit and name are plain text. `::raw` does not show whether a value is outdated, and it is empty if there is no value. Numbers with a unit get the decimal separator of the page language and keep their decimal places. Thousands separators are never added: `1004.5` becomes `1004,5` on a German page.

```html
<span class="ha-value ha-sensor ha-device-class-power" data-entity="sensor.example_solar_power">512.4&nbsp;W</span>
```

| Class | Meaning |
|---|---|
| `ha-value` | Every value |
| `ha-sensor`, `ha-binary-sensor` | Type of the entity |
| `ha-device-class-…` | Device class, if known |
| `ha-state-on`, `ha-state-off` | State of a binary sensor, shown as *on* or *off* in the page language |
| `ha-stale` | The value is outdated |
| `ha-unavailable` | Home Assistant has no value, the `span` is empty |
| `ha-missing` | Nothing has been received for this entity, the `span` is empty |

The tags which create a `span` also add a small stylesheet: outdated values are struck through, and *n/a* is shown where there is no value. Every rule of your own theme wins over it, for example:

```css
.ha-stale { text-decoration: none; opacity: 0.5; }
.ha-unavailable::after, .ha-missing::after { content: "–"; }
.ha-missing::after { content: none; }
```

> **Use these insert tags in normal text only.** Names, units and states come from Home Assistant. They are escaped for HTML text, which does not protect in other places. Do not put the tags into `<script>` or `<style>`, into `href`, `src` or event attributes such as `onclick`, or into any other attribute. A name like `javascript:…` would for example work as the target of a link. If you process `::raw` further, use it only for entities which deliver numbers or `on` and `off`.

### Updating values on an open page

| Insert tag | Output |
|---|---|
| `{{ha::sensor.example_solar_power::live}}` | Value and unit, updated automatically |
| `{{ha::sensor.example_solar_power::value::live}}` | Value without unit, updated automatically |

The tag adds a small script which asks for new values every 30 seconds while the page is visible. Home Assistant sends changes at most once a minute, so a page follows a sensor with a delay of up to about a minute and a half.

The visitors' browsers use the public address `/_homeassistant/live/…` without a token. It only answers requests with a signature which a `::live` tag has created, so only values you have placed on a page this way can be fetched. Be aware that somebody who has seen such a page, also a protected one, can keep fetching these values.

Script and stylesheet are installed with the public files of the bundle (`assets:install`, done automatically by Composer and the Contao Manager). If you use a content security policy, it has to allow scripts, styles and requests of your own website.

The page cache follows the values: a page is rebuilt when a shown value changes, and at the latest when it becomes outdated. A browser may still show its own copy until it loads the page again.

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
| `404` with `not_configured` | No token of at least 32 characters set, the interface is switched off |

## Security and privacy

- Transferred are the IDs, names and member counts of shared groups, the same for shared newsletter channels (no e-mail addresses), the names and submission counters of shared forms (no content), the labels and numbers of your own counters, the Contao version, the installation identifier and the shared blocks of the system status.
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
| `404` with `not_configured` | `HOME_ASSISTANT_TOKEN` is missing or shorter than 32 characters, or the web server cannot read `.env.local` |
| `401` although the token is correct | The web server does not pass the `Authorization` header to PHP |
| `member_groups` is empty | No group is both shared and active |
| `newsletters` is empty | No channel is shared, or the database has not been updated |
| `500`, error mentioning `haShare` or `tl_home_assistant` | The database has not been updated |
| `500` after updating the bundle | The application cache is outdated |
