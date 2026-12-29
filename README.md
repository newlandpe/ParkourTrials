<img src=".github/logo.png" align="right" width="128" alt="ParkourTrials logo">

# ParkourTrials

[![Build](https://github.com/newlandpe/ParkourTrials/actions/workflows/build.yml/badge.svg)](https://github.com/newlandpe/ParkourTrials/actions/workflows/build.yml)

ParkourTrials is a parkour plugin for Axolotl-PM with checkpoints, attempt limits and leaderboards.

## Features

- **Courses:** Start, ordered checkpoints and finish zones.
- **Attempt Limits:** Limit returns per run and starts per day, week or in total, separately for every course.
- **Leaderboards:** Best time of every player.
- **Storage:** YAML, JSON, SQLite or MySQL with asynchronous queries and live migration between them.
- **Fair Play:** Flight, effects, game mode changes and foreign teleports cancel the run.
- **API & Events:** Start, checkpoint, fall, finish and fail events for other plugins.
- **Localization:** Includes English and Ukrainian translations and selects a language using the player's client locale, with a configurable fallback.

## Commands & Permissions

| Command | Permission | Default | Description |
| --- | --- | --- | --- |
| `/parkour join <course>` | `parkourtrials.command.use` | `true` | Go to a course. |
| `/parkour leave` | `parkourtrials.command.use` | `true` | Leave the course. |
| `/parkour top <course>` | `parkourtrials.command.use` | `true` | Show the leaderboard. |
| `/parkour list` | `parkourtrials.command.use` | `true` | List courses. |
| `/parkour create <course>` | `parkourtrials.command.admin` | `op` | Create a course; your position is its spawn. |
| `/parkour select` | `parkourtrials.command.admin` | `op` | Toggle selection mode: break two blocks to select a zone. |
| `/parkour pos` | `parkourtrials.command.admin` | `op` | Select the block you are standing in. |
| `/parkour set <course> <start\|finish>` | `parkourtrials.command.admin` | `op` | Assign the selected zone. |
| `/parkour checkpoint <course>` | `parkourtrials.command.admin` | `op` | Add the selected zone as the next checkpoint; your position is its spawn. |
| `/parkour limit <course> <falls> <starts> [daily\|weekly\|total]` | `parkourtrials.command.admin` | `op` | Set limits, `0` means unlimited. |
| `/parkour fally <course> [y]` | `parkourtrials.command.admin` | `op` | Count a fall below this height. |
| `/parkour reset <course> <player>` | `parkourtrials.command.admin` | `op` | Reset the starts of a player. |
| `/parkour migrate <yaml\|json\|sqlite\|mysql>` | `parkourtrials.command.admin` | `op` | Move the data to another storage, replacing what it holds. |
| `/parkour delete <course>` | `parkourtrials.command.admin` | `op` | Delete a course with its records. |

`parkourtrials.bypass.attempts` ignores the limits.

## Usage

```
/parkour create forest
/parkour select
(break two blocks of the start)
/parkour set forest start
(break two blocks of the finish)
/parkour set forest finish
/parkour limit forest 5 3 daily
/parkour select
(selection mode off)
/parkour join forest
```

## Installation

Follow these quick steps to get ParkourTrials running on your server:

1. Download `ParkourTrials.phar` from the [Build workflow artifacts](https://github.com/newlandpe/ParkourTrials/actions/workflows/build.yml) or the [Releases page](https://github.com/newlandpe/ParkourTrials/releases).
2. Place `ParkourTrials.phar` in your server's `plugins/` directory.
3. Start the server. The plugin creates its configuration and locale files in `plugin_data/ParkourTrials/`.

The required virions (`libasynql`, `libLanguage`) are declared in `.poggit.yml` and included in the built PHAR.

## Configuration

`plugin_data/ParkourTrials/config.yml`:

```yaml
# Fallback locale used when a player's client locale is unavailable.
language: en_US

# Where records, attempts and saved items are stored: yaml, json, sqlite, mysql
storage:
  type: sqlite
  sqlite:
    file: parkour.db
  mysql:
    host: 127.0.0.1
    username: root
    password: ""
    schema: parkourtrials
    port: 3306
  worker-limit: 1
```

Keep the course spawn outside the start zone: a run begins when the player steps into it.

Courses are stored in `courses.yml`. The `hazards` list of a course (`water`, `lava`) is changed there.

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). Please note that this is a custom license. See the [LICENSE](LICENSE) file for details.
