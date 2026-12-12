# Chicken Crossing Road

A small endless "hop across traffic" game (Crossy-Road style) in vanilla HTML + CSS + JavaScript. No frameworks, no build step, no external assets — everything is drawn procedurally on a single `<canvas>`.

## Game summary
Player is a chicken that hops forward (up) one lane at a time across procedurally generated lanes: grass (safe, has blocking trees/rocks), road (cars + trucks that kill on contact), river (lily pads + floating logs; drown in water, ride logs), rail (a train arrives with a warning light + bell ~1s before). Score = furthest row reached. Death causes: hit by vehicle, drowned, train, or eagle (idle penalty after 6s of no forward progress). Restart is instant. High score + mute persist in localStorage.

## File structure
- `index.html` — document shell, canvas, title/gameover/pause overlays.
- `style.css` — layout, fonts, buttons, responsive scaling.
- `src/config.js` — `CFG` (all tuning constants) + `DEBUG` flags. Single source of truth.
- `src/rng.js` — seedable mulberry32 RNG; `?seed=` in URL pins the world.
- `src/storage.js` — localStorage high score + mute, try/catch wrapped.
- `src/particles.js` — fixed-pool particle bursts (death, hops).
- `src/audio.js` — WebAudio SFX/musical stings; AudioContext created on first gesture.
- `src/world.js` — lane generation + entity spawning (deterministic per seed).
- `src/player.js` — hop state machine, death checks.
- `src/entities.js` — vehicles, logs, lily pads, train, eagle update + render.
- `src/render.js` — scene drawing (grass/road/river/rail, overlays, shake).
- `src/input.js` — keyboard + touch + swipe directions.
- `src/game.js` — state machine (title/playing/gameover/pause), fixed-timestep loop.
- `src/main.js` — bootstrap: seed, resize, start loop, wire UI.

## Key rules
- 9-column grid; `TILE` is logical pixels, scaled by devicePixelRatio.
- Config object holds all constants — no magic numbers elsewhere.
- Seedable RNG via `?seed=`; same seed => identical world (replays reproducible).
- 60 Hz fixed timestep; world state deterministic. No per-frame allocations (pooled particles, recycled lanes).
- AudioContext created only after a user gesture; respect `prefers-reduced-motion` (no screen shake).

## Coding conventions
- ES modules. Each file focused, roughly under 300 lines.
- No comments unless the WHY is non-obvious. Prefer targeted edits over rewrites.
- Keep replies short; never paste whole files or long logs (grep/head/tail specific ranges).

## How to run
```
cd "C:\Claude Code Projects" && python3 -m http.server 8000
```
Then open `http://localhost:8000`. (Any static server works.)

**Read PROGRESS.md at the start of every session before doing anything.**