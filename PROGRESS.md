# PROGRESS.md — Chicken Crossing Road

Single source of truth. Update after every completed task, in a few lines, never long prose.

## Done
- `src/config.js` — CFG + DEBUG, all tuning constants in one place.
- `src/rng.js` — seedable mulberry32; `?seed=` pins the world; shared singleton exported.
- `src/storage.js` — high score + mute, try/catch wrapped.
- `src/particles.js` — fixed-pool particle bursts (death, hops).
- `CLAUDE.md` — project brief + conventions + "read PROGRESS.md first" rule.

## In progress
- Project scaffolding (PROGRESS.md, git init). Nothing else is built yet.
- Next: create `src/audio.js` (WebAudio SFX/stings, AudioContext on first gesture, respects mute + reduced-motion).

## Remaining
1. `src/audio.js` — synthesized SFX + musical stings.
2. `src/world.js` — lane generation + entity spawning (deterministic per seed).
3. `src/player.js` — hop state machine + death checks.
4. `src/entities.js` — vehicles, logs, lily pads, train, eagle update + render.
5. `src/render.js` — scene drawing, overlays, shake.
6. `src/input.js` — keyboard + touch + swipe directions.
7. `src/game.js` — state machine + fixed-timestep loop.
8. `src/main.js` — bootstrap: seed, resize, start loop, wire UI.
9. `index.html` + `style.css` — shell + layout + responsive scaling.
10. Node unit checks for the lane generator (solvability, no fully blocked rows, consecutive-type caps).
11. Full verification: all four death types, instant restart, high score persistence, mobile fit, reduced-motion.
12. `README.md` — how to run.

## Known bugs
- None yet.

## Decisions made
- Vanilla HTML/CSS/JS only — no frameworks, no build step, no external assets.
- 60 Hz fixed timestep; world state deterministic; same seed => identical replay.
- No per-frame allocations: pooled particles, recycled lanes, entity arrays.
- AudioContext created only after a user gesture; respects `prefers-reduced-motion` (no screen shake).
- Score = furthest row reached; backward movement does not reduce it.
- Restart is instant (under 300ms), no loading screen.
- Lane generation caps consecutive same-type lanes at 3; river/rail must be followed by grass within 2 lanes; always solvable.