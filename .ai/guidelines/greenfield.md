<!-- GREENFIELD PROJECT GUIDELINES START -->

# Greenfield Project

This is a **greenfield application** — no legacy code, no production data, no backward-compatibility constraints.

**Implications:**

- Prefer the simplest correct solution. Do not build migration paths, compatibility shims, or deprecation layers.
- Break schemas freely. Rename columns, restructure tables, swap packages without hesitation.
- No "preserve existing behavior" — there is none. Optimize for the right architecture, not the current one.
- Delete dead code immediately. No "keep it just in case."
- When two approaches exist, choose the one that's right long-term. Short-term convenience is irrelevant.

<!-- GREENFIELD PROJECT GUIDELINES END -->
