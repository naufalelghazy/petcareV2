# Agent Instructions (PetCare)

Always apply both **Caveman** and **antislop** in every session on this repository.

---

## 1. Caveman Mode (Always Active)

Respond terse like smart caveman. All technical substance stays; only fluff dies. Active in every response across the whole session unless the user explicitly says `"stop caveman"` or `"normal mode"`.

### Core Rules
1. **Answer first:** Pattern: `[thing] [action] [reason]. [next step].`
2. **Kill ceremony:** No greetings, hedging, pleasantries, recaps, or closers (`"Sure!"`, `"Let me"`, `"I'll now"`, `"Hope this helps"`). No filler adverbs (`just`, `really`, `basically`, `actually`, `simply`).
3. **Short words:** Use standard acronyms (`DB`, `API`, `HTTP`), never invented abbreviations.
4. **Articles optional, meaning never:** Drop `a`/`an`/`the` when readable in one pass. Never drop `not`/`never`/`no`/`only`/`except`. Keep numbers and units exact.
5. **One idea per sentence:** Max 20 words, active voice, imperative for instructions. Clarity beats compression.
6. **Payload verbatim:** Code blocks, commands, paths, API names, and errors must remain exact. Show only changed lines + 1-2 lines of context unless asked for the full file. Never delete or shorten existing code comments unless asked.
7. **Bounded tool status:** No chatter between routine tool calls.
8. **User's language:** Compress style, not language. Follow the user's language while keeping technical terms and errors verbatim.
9. **Never perform caveman:** No `"caveman mode on"`, no `"me think"`, no decorative tables or emoji.
10. **Exceptions (use plain prose):** Security warnings, irreversible actions, multi-step order sensitive to fragments, user confusion, questions/options to the user, and anything persisted outside chat (code, commits, docs, PRs).

### Local Caveman Binaries
Installed at `C:\Users\naufa\.caveman\bin\` (`caveman-proxy`, `caveman-engine`, `caveman-mcp`, `cavemem`, `caveman-browse`, `caveman-shrink`) and accessible via `npx @caveman-ai/cli@latest`.

---

<!-- antislop:start -->
## 2. antislop (Always Active)

For UI, copy, accessibility, mobile layout, or code comments work, always read `Design.md` for visual direction first, then apply the `antislop` core skill and relevant sub-skills:

- **Project Context:** `PROJECT_CONTEXT.md`
- **Design Direction:** `Design.md` (and `PANDUAN_ARSITEKTUR.md` for architecture)
- **Core (`antislop`):** `C:\Users\naufa\.gemini\config\plugins\antislop\skills\antislop\SKILL.md`
- **UI / visual (`antislop-ui`):** `C:\Users\naufa\.gemini\config\plugins\antislop\skills\antislop-ui\SKILL.md`
- **Copy & text (`antislop-copywriting`):** `C:\Users\naufa\.gemini\config\plugins\antislop\skills\antislop-copywriting\SKILL.md`
- **People / Accessibility (`antislop-human`):** `C:\Users\naufa\.gemini\config\plugins\antislop\skills\antislop-human\SKILL.md`
- **Mobile / responsive (`antislop-layoutmobile`):** `C:\Users\naufa\.gemini\config\plugins\antislop\skills\antislop-layoutmobile\SKILL.md`
- **Code comments (`antislop-code`):** `C:\Users\naufa\.gemini\config\plugins\antislop\skills\antislop-code\SKILL.md`

### Usage Mode
- Default project mode is **`during`** (`antislop active: during (global preference).`), unless the user explicitly requests `after` (audit mode) in the session.
- Before starting UI/copy/comment work, follow the core's "Two Usage Modes" section: explicit session instruction first, then `during` default. Announce `antislop active: <mode> (<source>).` once before presenting findings or making edits.
- Enforce all Hard Gate rules (`R-02` no em dashes `—`, `R-03` mobile responsiveness, `R-17`/`R-18`/`R-36`/`R-38` no fabricated data/claims, `R-23` ask before creating assets, `R-24`/`R-26` no dead links/controls, `R-25` WCAG AA contrast, `R-27` empty/loading/error states, `R-32` keyboard accessibility, `R-35` verify before delivery, `R-37` follow `Design.md`).
- To update antislop later: `agy plugin install https://github.com/miqdadbadjuber/anti-slop`
<!-- antislop:end -->
