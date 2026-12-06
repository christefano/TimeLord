# TimeLord

*TimeLord* lets you log time on Kanboard tasks without leaving the current page. Use its modal dialog to find a task and enter time and estimates, and you can also undo the last entry and see what time you've logged lately. If installed, [KanDo](https://github.com/christefano/KanDo) adds TimeLord's actions to its command modal.


## What TimeLord does

- Finds a task by number, subject, or project name. Type `123`, `migration`, or `invoice`. Every word has to match the task title or the project name.
- Logs time spent. The amount you enter is added to the task's Time spent field.
- Sets the estimate. The amount you enter replaces the task's Time estimated field.
- Supports several time formats: `1h 30m`, `90m`, `1:30`, or `1.5`. A Kanboard admin can customize which times show in TimeLord's modal on the settings page at Settings -> TimeLord.
- Undoes any of your entries, even if others logged time since. Undoing an estimate puts the old value back only if nobody changed it after you.
- Lists the entries you logged lately, with Undo and Log again beside each, and a total for today.
- Opens from the Log time link on a task's sidebar, from KanDo, or from your own script with `TimeLord.open()`.


## Screenshots

![The Log time dialog over a task in Classic (light), with a time, an estimate, and a comment filled in.](docs/screenshots/classic-light-dialog.jpg)

The modal dialog opens over the page you're on. Customizable quick-add presets under the field add the time, and they can be clicked one after the other to add more time (e.g. click `+1h` and then click `+5m` to update the Time spent field `1.08` hours).

![The Log time dialog over a task in Gitano (dark).](docs/screenshots/gitano-dark-dialog.jpg)

The modal dialog inherits its colors from the active theme. (This is [Gitano](https://github.com/christefano/LoveTheme) in dark mode, and the *Update task* dropdown comes from [CommentTater](https://github.com/christefano/CommentTater).)

![The TimeLord settings page in Classic (light), with the quick-add times field.](docs/screenshots/classic-light-settings.jpg)

![The TimeLord settings page in Gitano (dark).](docs/screenshots/gitano-dark-settings.jpg)

Admins can customize the quick-add times on the TimeLord settings page.


## KanDo actions

When [KanDo](https://github.com/christefano/KanDo) is installed, its command modal lists TimeLord actions:

- **Log time** opens the modal dialog. On a task page, that task is already picked.
- **Recently logged tasks** opens the modal dialog with your recent entries.
- **Undo last logged time** undoes your newest entry that is still standing.
- **TimeLord settings** opens the settings page. Only admins see it.


## Who can log time

Project members, project managers, and admins can log time entries. Viewers can't, and the link and the actions refuse them on the server, too. Search only finds tasks in projects where you can log time. Closed tasks are included, and archived projects aren't.

Each person can see and undo only their own time entries.


## Settings

Admins open Settings -> TimeLord (or open *TimeLord settings* from KanDo).

**Quick-add times** are the time presets under Time spent. Type them separated by commas, such as `5m, 15m, 30m, 1h, 1h 30m`. You can have up to 12. They show in the order you type them. Leave the field empty (or press Reset to default) for `1m, 2m, 5m, 15m, 30m, 1h, 2h`.

An invalid time entry, e.g. `5x`, is rejected and nothing is saved.


## Theme support

The modal dialog draws itself with a few CSS variables: `--tlord-surface`, `--tlord-text`, `--tlord-muted`, `--tlord-accent`, `--tlord-border`, `--tlord-selected`, `--tlord-radius`, `--tlord-shadow`, `--tlord-font`, `--tlord-field` (input background), `--tlord-on-accent` (text on the Log time button), `--tlord-danger`, and `--tlord-scrim`. A theme can also set `--tlord-primary-bg` and `--tlord-primary-fg` for the Log time button.

The defaults read KanDo's `--kando-*` variables first, then the theme's `--sj-m-*` popup variables, then Kanboard's own.

TimeLord's modal dialog inherits its colors from the active theme. It follows the same popup colors a [LoveTheme](https://github.com/christefano/LoveTheme) theme gives KanDo and its own dialogs. Classic (and Kanboard without LoveTheme) use Kanboard's own colors.


## Compatibility

Kanboard 1.2.55 or later, on SQLite, MySQL (MariaDB), or PostgreSQL. It changes no core file and doesn't override any templates or services. It writes core's own task fields through the task modification model, so Kanboard's usual task events and notifications fire like normal.

TimeLord adds one `timelord_log` table with a row per entry. Removing the plugin leaves the table behind and leaves your tasks' times as they are.


## Install

See [INSTALL.md](INSTALL.md).


## Other plugins

TimeLord works with several other plugins by the same author:

- [BusyBee](https://github.com/christefano/BusyBee) adds one-click questions about your projects and tasks like "What is late?" and "Who's overloaded?" to the top of Kanboard's dashboard pages. [KanDo](https://github.com/christefano/KanDo) adds BusyBee's actions to its command modal.
- [CommentTater](https://github.com/christefano/CommentTater) lets you update a task's fields while posting a comment and allow comments with task changes but without any text. [HmmYeah](https://github.com/christefano/HmmYeah) converts its *Update task* form's task time and estimates, too.
- [DraftPunk](https://github.com/christefano/DraftPunk) is a Kanboard CMS that adds a home page and nested pages. Pages can be public or limited to logged-in users, groups, and projects, have their own URLs and revision histories, and can be locked from edits or archived (unpublished).
- [FetchQuest](https://github.com/christefano/FetchQuest) makes Kanboard pages load faster using prefetch. Hover over a link to invisibly fetch the page in the background, and click the link to swap it in without a full reload.
- [HmmYeah](https://github.com/christefano/HmmYeah) lets you enter task time and estimates as hours and minutes. By default, Kanboard uses decimal hours, and *HmmYeah* converts time entries entered as `1h 25m` or `1:25` into `1.42` on the fly.
- [KanDo](https://github.com/christefano/KanDo) adds a command modal to Kanboard. Press Cmd-K / Ctrl-K to open KanDo, type a few letters to find tasks, projects, and pages. Other plugins (like [SortaFolders](https://github.com/christefano/SortaFolders) and [TimeLord](https://github.com/christefano/TimeLord)) can add their own commands.
- [LoveTheme](https://github.com/christefano/LoveTheme) is an appearance switcher that brings a variety of modern layouts and themes to Kanboard. It also adds support for custom favicons, site logos, and login page styling, and it has a [Customizer](https://github.com/creecros/Customizer) import option, too.
- [NotifyMe](https://github.com/christefano/NotifyMe) emails you about your own actions in a project, adds a vacation mode, notifies users of failed login attempts, and gives admins control of how many notifications are shown in the Notifications menu.
- [NotKanboard](https://github.com/christefano/NotKanboard) helps whitelabel Kanboard with your own product name. It replaces “Kanboard” in page titles, outgoing emails, and a few other places with whatever custom string you set in NotKanboard’s config.php file.
- [SortaFolders](https://github.com/christefano/SortaFolders) lets admins and project managers sort projects into folders, add folder notes and descriptions, set a global folder icon, change the term used for "Folders" to Portfolios, Project groups, Spaces, etc., and grant access to users and groups who are in a project to other projects in the same folder.
- [TagAlong](https://github.com/christefano/TagAlong) extends [Mailmagik](https://github.com/creecros/Mailmagik) and groups every email about one task into one email thread, points Reply-To to the reply-by-email address, allows Kanboard admins to customize the email subject format, and can filter autoreplies (like out-of-office messages), email signatures, and quoted text out of incoming emails.


## License

GPL v2. See [LICENSE](LICENSE).
