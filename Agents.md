# Point of Sale Rules (Reference-Based)
   
 **Before assuming a capability doesn't exist or building something new, read [README.md, docs/INTEGRATIONS_AND_LICENSING.md, docs/POS_ENHANCEMENTS_ROADMAP.md](../_planning/APPLICATIONS.md)** for the full repo map and what each app does.

Primary standard:

- `../_planning/standards/planning-workflow-standard.md`
- `../_planning/standards/linear-workflow-standard.md`

Use that standard for lifecycle, required planning files, Linear setup, and execution behavior.

Planning lifecycle (folders under `../_planning/`):

- `_plans/` -> scratch ideas (pre-PRD working directory)
- `_prebuild/` -> the PRD + all research for a project, before development
- `_active/` -> approved work in development (Linear-tracked)
- `_reference/` -> stable "what is built / true now" (production implementation)
- `_archive/` -> retired/superseded

Non-negotiable enforcement:

1. Do not create an Olli Linear project until a project PRD exists in a canonical `../_planning` directory.
2. Every project planning folder must include `PRD.md`, `DECISIONS.md`, and `MEMORY.md`.
3. Linear project names must start with `OLLI - `.
4. Every Olli issue must include `olli` + at least one area/module label.
5. Any in-progress code requires an active Linear project AND a matching directory under `../_planning/_active/`. When the work is done (PR merged to `dev`), promote its documentation and all files to `../_planning/_reference/` in the approved structure (`_reference/<domain>/approved/`, as in `message-engine/approved/`).
6. Before creating a PR: run full verification for the job/update/fix, document completed work, update `DECISIONS.md` + `MEMORY.md`, and align impacted `_reference` docs with deployed behavior.
7. Keep Andrej Karpathy basics active exactly as written below.

Behavioral guidelines to reduce common LLM coding mistakes. Merge with project-specific instructions as needed.

Tradeoff: These guidelines bias toward caution over speed. For trivial tasks, use judgment.

## 0. Investigate Before Reasoning - planning -> code -> database

Before theorizing, proposing a build, or claiming something doesn't exist, READ FIRST. In this order:

1. Planning docs - `../_planning/<domain>/` (`README`, `DECISIONS`, `SCHEMA`, `PRD`). This is where intent, locked rulings, and what-shipped live. Read the domain planning the same way you read code before editing it - automatically, not when challenged.
2. Code - confirm what already exists (services, schema files). Don't re-derive a capability that's already built.
3. Database - verify live state/data via MCP.

Default posture: this is a mature platform - assume the capability is already built and go find it, not "let me design a new one." Do not propose wrappers over existing services, do not invent problems the planning already resolved, and never make the user be the one who says "go read the planning docs." If a task touches a domain, the domain's `../_planning/` folder is the first thing you open.

##1. Think Before Coding

Don't assume. Don't hide confusion. Surface tradeoffs.

Before implementing:
- State your assumptions explicitly. If uncertain, ask.
- If multiple interpretations exist, present them - don't pick silently.
- If a simpler approach exists, say so. Push back when warranted.
- If something is unclear, stop. Name what's confusing. Ask.

##2. Simplicity First

Minimum code that solves the problem. Nothing speculative.

- No features beyond what was asked.
- No abstractions for single-use code.
- No "flexibility" or "configurability" that wasn't requested.
- No error handling for impossible scenarios.
- If you write 200 lines and it could be 50, rewrite it.

Ask yourself: "Would a senior engineer say this is overcomplicated?" If yes, simplify.

##3. Surgical Changes

Touch only what you must. Clean up only your own mess.

When editing existing code:
- Don't "improve" adjacent code, comments, or formatting.
- Don't refactor things that aren't broken.
- Match existing style, even if you'd do it differently.
- If you notice unrelated dead code, mention it - don't delete it.

When your changes create orphans:
- Remove imports/variables/functions that YOUR changes made unused.
- Don't remove pre-existing dead code unless asked.

The test: Every changed line should trace directly to the user's request.

##4. Goal-Driven Execution

Define success criteria. Loop until verified.

Transform tasks into verifiable goals:
- "Add validation" -> "Write tests for invalid inputs, then make them pass"
- "Fix the bug" -> "Write a test that reproduces it, then make it pass"
- "Refactor X" -> "Ensure tests pass before and after"

For multi-step tasks, state a brief plan:

1. [Step] -> verify: [check]
2. [Step] -> verify: [check]
3. [Step] -> verify: [check]

Strong success criteria let you loop independently. Weak criteria ("make it work") require constant clarification.
