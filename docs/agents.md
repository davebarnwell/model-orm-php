# Using Model ORM with a coding agent

The [freshsauce-model skill](../.agents/skills/freshsauce-model/SKILL.md) helps a coding agent work with this package's conventions. It points to the guides shipped with the installed version. It contains instructions only and grants no database access.

## In a consuming project

After installing `freshsauce/model`, try a request like this with any agent that can read project files.

> Read `vendor/freshsauce/model/.agents/skills/freshsauce-model/SKILL.md`. Review our Product model against its migration. Check enum casts, PHPStan types and how an omitted field differs from an explicit null.

Use the actual package directory from `composer show freshsauce/model --path` if your project has a custom vendor directory. For a persistent pointer, put the path in your project's existing agent instructions.

### Codex discovery

[Codex discovers project skills](https://learn.chatgpt.com/docs/build-skills#where-codex-loads-local-skills) under `.agents/skills/`. In the ORM checkout the skill is already there. In a consuming project with the default Composer layout, review the skill first, then run these commands from the project root on a system with symbolic links.

```sh
mkdir -p .agents/skills
ln -s ../../vendor/freshsauce/model/.agents/skills/freshsauce-model .agents/skills/
```

The link follows Composer updates and becomes available after `composer install` on a fresh checkout. Keep any existing project skill of the same name and use the direct path above if there's a conflict. For clients without symlink support, use the direct path too.

Check for `freshsauce-model` in `/skills`, then try a task such as the following.

> Use $freshsauce-model to add a finder for published products. Show the type PHPStan infers and test the query against a disposable database.

## Maintaining the skill

Keep examples and API details in the topic guides. When a PR changes a convention or moves a guide, update the [skill](../.agents/skills/freshsauce-model/SKILL.md) in the same PR. CI checks the skill name, description and local file links. Review the advice against the public API and try a representative task from a consuming project. Keep proposals in the roadmap.

The [Agent Skills format](https://agentskills.io/specification) lets projects share these instructions without a background service. An [MCP server](https://modelcontextprotocol.io/docs/learn/server-concepts) would be useful for clients that need live, structured information such as an authorised schema snapshot. Keep any future database integration optional and let the host control access.
