"""Turn a spell of the game data into a short scene for public/js/skill-scene.js.

A scene is a list of events on a top-down map: areas with their size over time,
movement, projectiles and chains. Distances are metres, times are seconds.
Effects that need charges or another condition are left out.
"""
import re

HARM, HELP = "harm", "help"
LONGEST = 4
WIDEST = 20  # larger circles are searches for marked targets, not visible areas
WALK = 5.5  # metres per second, normal running speed


def as_list(value):
    return value if isinstance(value, list) else [] if value is None else [value]


def num(value, default=0.0):
    try:
        return float(value)
    except (TypeError, ValueError):
        return default


def tidy(value):
    return round(value, 2) + 0.0


def track(text, duration):
    """Keyframes [[time, value], ...] of "A 0:4;0.8:7", "0-12" or "5"."""
    text = str(text)
    if ":" in text:
        return [[tidy(float(t)), tidy(float(v))] for t, v in re.findall(r"([\d.]+)\s*:\s*(-?[\d.]+)", text)]
    grows = re.fullmatch(r"\s*([\d.]+)-([\d.]+)\s*", text)
    if grows:
        return [[0, float(grows[1])], [tidy(duration), float(grows[2])]]
    return [[0, tidy(num(text))]]


def side(target):
    return HARM if target in ("enemy", "enemyplayers", "enemymobs", "allmobs") else HELP


def conditional(node):
    """Whether the effect only happens with charges, on low health and the like."""
    return any(key[:2] == "If" and key not in ("IfOwnLoadPercent", "IfTargetType") or key in ("or", "and") for key in node)


class SceneBuilder:
    def __init__(self, spells):
        self.spells = spells

    def build(self, name):
        spell = self.spells[name]
        target = spell.get("@target", "self")
        self.events, self.effects, self.more = [], {}, False
        self.on_self, self.type = target == "self", spell.get("@uitype")
        self.range = 0 if self.on_self else num(spell.get("@castrange"))
        cast = num(spell.get("@castingtime"))
        start = cast + num(spell.get("@hitdelay"))

        flight = 0
        shot = next((p for p in as_list(spell.get("projectile")) if isinstance(p, dict)), None)
        override = spell.get("projectileoverride")
        if shot is None and isinstance(override, dict):
            weapon = as_list(override.get("weapon"))
            shot = next(iter(as_list(weapon[0].get("projectile"))), None) if weapon else None
        if shot and num(shot.get("@flyspeed")) and not self.on_self:
            flight = self.range / num(shot["@flyspeed"])
            self.events.append({"t": "shot", "s": tidy(start), "d": tidy(flight)})

        center = "caster" if self.on_self else "target"
        start += flight
        self.walk(name, start, center, 0, set())

        # A channelled skill keeps its effects in a node of its own and repeats them
        for node in as_list(spell.get("channelingspell")):
            count, every = int(num(node.get("@effectcount"), 1)), num(node.get("@effectinterval"))
            before = len(self.events)
            key = f"{name}/channel"
            self.spells[key] = node
            self.walk(key, start + num(node.get("@initialeffectinterval")), center, 1, set())
            if len(self.events) == before and not self.on_self:
                self.events.append({"t": "hit", "s": tidy(start)})
            for event in self.events[before:]:
                self.repeat(event, count, every)
            if node.get("@endeffect"):
                self.walk(node["@endeffect"], start + min(LONGEST, count * every), "caster" if node.get("@endeffecttarget") == "caster" else center, 1, set())

        if not any(e["t"] == "area" for e in self.events):
            self.outline(spell, start)
        if not any(e["t"] in ("area", "chain", "hit") for e in self.events) and target not in ("self", "ground"):
            self.events.append({"t": "hit", "s": tidy(start)})
        if not self.events:
            self.events.append({"t": "self", "s": tidy(start)})
        if not self.effects and spell.get("@uitype") in ("damage", "buff"):
            self.effect(spell["@uitype"])

        scene = {"range": tidy(self.range), "cast": tidy(cast), "to": "self" if self.on_self else "ground" if target == "ground" else side(target), "ev": self.events, "fx": self.effects}
        if self.more:
            scene["more"] = True
        return scene

    # -- events --------------------------------------------------------------
    def repeat(self, event, count, every):
        if event["t"] in ("area", "hit", "shot") and "n" not in event and count > 1 and every > 0:
            event["n"], event["i"] = min(count, max(2, int(LONGEST / every))), tidy(every)
            if "d" in event:
                event["d"] = tidy(min(event["d"], max(every, 0.25)))

    def walk(self, name, start, center, depth, seen):
        if name in seen or depth > 3 or name not in self.spells:
            return
        seen = seen | {name}
        spell = self.spells[name]
        moved = 0
        for key in ("dash", "teleport", "knockback", "pull"):
            for node in as_list(spell.get(key)):
                if not isinstance(node, dict):
                    node = {}
                own = key in ("dash", "teleport") or node.get("@target") == "self"
                if conditional(node):
                    continue
                if own and depth == 0:
                    moved = self.move(key, node, start)
                    if node.get("@endeffect"):
                        self.walk(node["@endeffect"], start + moved, "caster", depth + 1, seen)
                elif not own and side(node.get("@target")) == HARM:
                    self.effect("pull" if key == "pull" else "push", num(node.get("@distance")), "m")

        for node in as_list(spell.get("spelleffectarea")):
            if isinstance(node, dict) and not conditional(node):
                self.area(node, start, center)
                self.collect(node.get("@effect"), depth + 1, seen)
                # An area that ends on its first target often bursts there
                if node.get("@deletewhenmaxtargetshit") == "true":
                    self.burst(node.get("@effect"), start, node)

        for node in as_list(spell.get("aura")):
            if not conditional(node) and num(node.get("@auraradius")):
                kind = self.kind(node.get("@spell"))
                if kind is None:
                    continue
                where = "caster" if node.get("@target") == "self" else center
                self.add({"t": "area", "at": where, "s": tidy(start), "d": tidy(min(LONGEST, num(node.get("@time"), 1) or 1)), "w": kind,
                          "sh": {"k": "circle", "r": [[0, num(node["@auraradius"])]]}, "follow": True})
                self.collect(node.get("@spell"), depth + 1, seen)

        for node in as_list(spell.get("pulsingspell")):
            if conditional(node):
                continue
            count, every = int(num(node.get("@count"), 1)), num(node.get("@interval"), 1)
            before = len(self.events)
            where = "caster" if node.get("@target") == "self" else center
            self.walk(node.get("@spell"), start + num(node.get("@initialinterval")), where, depth + 1, seen)
            for event in self.events[before:]:
                self.repeat(event, count, every)
                if event.get("at") == "caster":
                    event["follow"] = True

        for node in as_list(spell.get("castspellafterdistancemoved")):
            # The caster runs and leaves an area behind every few metres
            step = num(node.get("@castafterdistancemoved"))
            if 0 < step <= 6 and depth == 0:
                stride = step / WALK
                self.events.append({"t": "walk", "s": tidy(start), "d": tidy(stride * 4), "m": step * 4})
                for i in range(5):
                    self.walk(node.get("@spell"), start + i * stride, "caster", depth + 1, seen)

        for node in as_list(spell.get("chainspell")):
            if not conditional(node):
                self.events.append({"t": "chain", "s": tidy(start), "n": int(num(node.get("@maxcount"), 1)), "i": tidy(num(node.get("@interval"))), "r": num(node.get("@maxdistance"))})
                self.collect(node.get("@spell"), depth + 1, seen)

        for node in as_list(spell.get("applyspell")):
            if conditional(node):
                continue
            if node.get("@effectarearadius"):
                self.circle(node, start, center)
            where = "caster" if node.get("@target") == "self" else center
            self.walk(node.get("@spell"), start, where, depth + 1, seen)
        self.own_effects(spell, start, center)
        if depth == 0 and spell.get("multispell"):
            self.more = True

    def move(self, key, node, start):
        speed = num(node.get("@movespeed"), 20)
        if key == "teleport":
            self.events.append({"t": "blink", "s": tidy(start)})
            return 0.1
        if key == "knockback":
            distance = num(node.get("@distance"))
            self.events.append({"t": "back", "s": tidy(start), "d": tidy(distance / speed), "m": distance})
            return distance / speed
        duration = max(0.12, self.range / speed)
        self.events.append({"t": "dash", "s": tidy(start), "d": tidy(duration)})
        return duration

    def add(self, event):
        same = next((e for e in self.events if e["t"] == "area" and e["at"] == event["at"] and e["w"] == event["w"] and e["sh"] == event["sh"] and e.get("off") == event.get("off") and abs(e["s"] - event["s"]) < 0.3), None)
        if same:
            same["d"] = max(same["d"], event["d"])
        else:
            self.events.append(event)

    def area(self, node, start, center):
        kind = self.area_side(node)
        if kind is None:
            return
        duration = num(node.get("@time"), 0.3)
        position = node.get("@position")
        at = "caster" if position == "atcaster" else "target" if position == "attarget" and not self.on_self else center
        for shape, offset in self.shapes((node.get("area") or {}).get("shape"), duration):
            event = {"t": "area", "at": at, "s": tidy(start), "d": tidy(max(0.25, min(LONGEST, duration))), "w": kind, "sh": shape}
            if offset:
                event["off"] = offset
            self.add(event)

    def shapes(self, node, duration, chain=()):
        """Flatten nested nodes; every one turns the frame and moves along it."""
        for item in as_list(node):
            if not isinstance(item, dict):
                continue
            for value in as_list(item.get("node")):
                step = [num(value.get("@angle")), track(value.get("@distance", 0), duration)]
                yield from self.shapes(value, duration, (*chain, step))
            offset = [s for s in chain if s[0] or any(v for _, v in s[1])]
            for value in as_list(item.get("circle")):
                if value.get("@radius"):
                    yield {"k": "circle", "r": track(value["@radius"], duration)}, offset
            for value in as_list(item.get("arc")):
                yield {"k": "arc", "a": track(value.get("@angle", 360), duration), "ri": track(value.get("@innerradius", 0), duration), "ro": track(value.get("@outerradius", 0), duration)}, offset
            for value in as_list(item.get("rectangle")):
                if value.get("@width"):
                    yield {"k": "rect", "w": track(value["@width"], duration), "h": track(value.get("@height", 1), duration)}, offset

    def circle(self, node, start, center):
        radius = num(node.get("@effectarearadius"))
        if 0 < radius <= WIDEST:
            at = "caster" if node.get("@target") == "self" else center
            self.add({"t": "area", "at": at, "s": tidy(start), "d": 0.45, "w": side(node.get("@target")), "sh": {"k": "circle", "r": [[0, radius]]}})

    def burst(self, name, start, node):
        for key in ("directattributechange", "applyspell", "stun", "silence"):
            for effect in as_list((self.spells.get(name) or {}).get(key)):
                if 0 < num(effect.get("@effectarearadius")) <= WIDEST and not conditional(effect):
                    self.events.append({"t": "burst", "r": num(effect["@effectarearadius"]), "w": self.area_side(node)})
                    return

    def outline(self, spell, start):
        """Nothing hits an area by itself: use the marks the game draws on the ground."""
        for node in as_list(spell.get("spellindicationarea")):
            if isinstance(node, dict):
                self.area({**node, "@time": 0.45}, start, "caster" if self.on_self else "target")
        if not self.events:
            for key in ("nop", "dummy"):
                for node in as_list(spell.get(key)):
                    self.circle(node, start, "caster" if self.on_self else "target")

    # -- effects -------------------------------------------------------------
    def kind(self, name):
        """Whether a spell is aimed at enemies, at allies or only at its owner (None)."""
        targets, queue, seen = [], [name], set()
        while queue:
            current = queue.pop()
            if current in seen or current not in self.spells:
                continue
            seen.add(current)
            for key, value in self.spells[current].items():
                for node in as_list(value):
                    if key[0] != "@" and isinstance(node, dict):
                        targets.append(str(node.get("@target")))
                        if key in ("applyspell", "pulsingspell"):
                            queue.append(node.get("@spell"))
        if any(side(t) == HARM for t in targets):
            return HARM
        return HELP if any(t.startswith("friend") for t in targets) else None

    def area_side(self, node):
        """Areas can be open to everybody; then their effect tells who they are for."""
        target = str(node.get("@target"))
        if side(target) == HARM or target.startswith("friend"):
            return side(target)
        if "hostile" in str(node.get("@areatag")):
            return HARM
        found = self.kind(node.get("@effect") or node.get("@spell"))
        if found is None and target != "self":
            return HARM if self.type in ("damage", "crowdcontrol") else HELP
        return found

    def effect(self, name, value=0, unit="s"):
        self.effects[name] = max(self.effects.get(name, 0), tidy(value))

    def collect(self, name, depth, seen):
        if name in self.spells and depth <= 4 and name not in seen:
            spell = self.spells[name]
            self.own_effects(spell, None, None)
            for key in ("applyspell", "pulsingspell"):
                for node in as_list(spell.get(key)):
                    if not conditional(node):
                        self.collect(node.get("@spell"), depth + 1, seen | {name})
            for key in ("knockback", "pull"):
                for node in as_list(spell.get(key)):
                    if isinstance(node, dict) and side(node.get("@target")) == HARM and not conditional(node):
                        self.effect("pull" if key == "pull" else "push", num(node.get("@distance")))

    def own_effects(self, spell, start, center):
        def nodes(key):
            for node in as_list(spell.get(key)):
                if isinstance(node, dict) and not conditional(node):
                    if start is not None and node.get("@effectarearadius"):
                        self.circle(node, start, center)
                    yield node

        for key in ("directattributechange", "attributechangeovertime"):
            for node in nodes(key):
                if node.get("@attribute") == "health":
                    value, harm = num(node.get("@change")), side(node.get("@target")) == HARM
                    if value < 0 and harm:
                        self.effect("damage")
                    elif value > 0 and not harm:
                        self.effect("heal")
        for key in ("stun", "root", "silence"):
            for node in nodes(key):
                if side(node.get("@target")) == HARM:
                    self.effect(key, num(node.get("@time")))
        for node in nodes("forcedmovement"):
            if side(node.get("@target")) == HARM:
                self.effect("fear", num(node.get("@time")))
        for node in nodes("damageshield"):
            self.effect("shield", num(node.get("@time")))
        for node in nodes("reflectdamageactive"):
            self.effect("reflect", num(node.get("@time")))
        for node in nodes("invisibility"):
            self.effect("invisible", num(node.get("@time")))
        for node in nodes("invincibility"):
            self.effect("immune", num(node.get("@time")))
        for node in nodes("transformation"):
            self.effect("transform", num(node.get("@time")))
        for node in nodes("buffovertime"):
            value, harm = num(str(node.get("@value")).split(";")[0]), side(node.get("@target")) == HARM
            if node.get("@type") == "movespeedbonus":
                if harm and value < 0:
                    self.effect("slow", num(node.get("@time")))
                elif not harm and value > 0:
                    self.effect("haste", num(node.get("@time")))
            elif harm and value < 0:
                self.effect("weaken", num(node.get("@time")))
            elif not harm and value > 0:
                self.effect("buff", num(node.get("@time")))
