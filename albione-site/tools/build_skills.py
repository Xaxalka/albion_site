#!/usr/bin/env python3
"""Build database/data/skills.json from the Albion game data.

Usage:
    git clone --depth 1 https://github.com/ao-data/ao-bin-dumps
    python3 tools/build_skills.py ao-bin-dumps database/data/skills.json

Also writes skill-scenes.json next to it, the data of the animated diagrams.

Reads items.json, spells.json and localization.json. For every tier 4 weapon and
armor piece it writes the list of its skills, and for every skill the English and
Russian texts with the numbers filled in. Skills with a number that cannot be
found lose that sentence, so the site never shows a guess.
"""
import json
import re
import sys
from pathlib import Path

from skill_scenes import SceneBuilder

LANGS = {"en": "EN-US", "ru": "RU-RU"}
UNITS = {"en": {"s": "s", "m": "m"}, "ru": {"s": "с", "m": "м"}}
ALIASES = {"channeling": "channelingspell"}
SECONDS = {"time", "duration", "interval", "timewindow", "hitdelay", "totalduration", "effectinterval", "initialinterval",
           "castingtime", "recastdelay", "connectiontime", "standtime", "lifetime", "maxduration", "minduration", "cooldown", "delay"}
METRES = {"effectarearadius", "auraradius", "distance", "radius", "radius_start", "radius_max", "castrange", "range", "maxdistance", "enddistance", "aggroradius", "length", "width",
          "radius_end", "maxrange", "minrange", "expireafterdistance", "removeradius", "castrangetolerance"}
COUNTS = {"maxcharges", "atleastcharges", "maxstack", "count", "charges", "maxeffectareatargets", "effectcount", "energyusage", "maxtargets", "mincharges", "maxcount", "maxauratargets"}


class Missing(Exception):
    pass


def as_list(value):
    return value if isinstance(value, list) else [] if value is None else [value]


def number(value):
    return float(value)


def curve(text):
    """Values of a growing area: "A 0:4;0.8:7" (time:value), "0-12" or "5"."""
    if ":" in text:
        return [float(v) for v in re.findall(r":\s*(-?[\d.]+)", text)]
    return [float(v) for v in re.findall(r"[\d.]+", text)]


def show(value, digits=2):
    return f"{round(abs(value) + 1e-9, digits):g}"


class Data:
    def __init__(self, folder):
        items = json.load(open(folder / "items.json"))["items"]
        spells = json.load(open(folder / "spells.json"))["spells"]
        texts = json.load(open(folder / "localization.json"))["tmx"]["body"]["tu"]
        self.items = {i["@uniquename"]: i for group in ("weapon", "equipmentitem", "transformationweapon") for i in items[group]}
        self.spells = {}
        self.passive = set()
        for group in ("activespell", "passivespell", "togglespell"):
            for spell in spells[group]:
                self.spells[spell["@uniquename"]] = spell
                if group == "passivespell":
                    self.passive.add(spell["@uniquename"])
        self.texts = {t["@tuid"]: {v["@xml:lang"]: v.get("seg") for v in as_list(t.get("tuv"))} for t in texts}

    def item_spells(self, name, seen=()):
        """Own skills plus those of the referenced item, minus the removed ones."""
        item = self.items.get(name)
        if item is None or name in seen:
            return []
        block = item.get("craftingspelllist") or {}
        base = self.item_spells(block["@reference"], (*seen, name)) if block.get("@reference") else []
        removed = {s["@uniquename"] for s in as_list(block.get("removespell"))}
        return [s for s in base if s["@uniquename"] not in removed] + as_list(block.get("craftspell"))

    def text(self, tag, lang):
        return (self.texts.get(tag) or {}).get(LANGS[lang])

    # -- numbers -------------------------------------------------------------
    def lookup(self, spell, path):
        """Return (attribute, value, parents) for a path like buffovertime[0].value."""
        node, parents = self.spells.get(spell), []
        if node is None:
            raise Missing(spell)
        parts = path.split(".")
        for part in parts[:-1]:
            match = re.fullmatch(r"(\w+)(?:\[(\d+)\])?", part)
            if not match:
                raise Missing(path)
            name = ALIASES.get(match[1].lower(), match[1].lower())
            key = next((k for k in node if k.lower() == name), None)
            options = as_list(node.get(key)) if key else []
            if not options:
                options = self.shapes(node, name)
            index = int(match[2] or 0)
            if name == "ifcharge" and options:
                options = as_list(options[0].get("change"))
            if index >= len(options) or not isinstance(options[index], dict):
                raise Missing(path)
            node = options[index]
            parents.append((name, node))
        return parts[-1].lower(), node, parents

    @staticmethod
    def shapes(area, name):
        """Circles, rectangles and nodes of an effect area: area > shape > (node >) circle."""
        found = []
        for wrapper in as_list(area.get("area")):
            for shape in as_list(wrapper.get("shape")):
                holders = [shape, *as_list(shape.get("node"))]
                found += [s for holder in holders for k, v in holder.items() if k.lower() == name for s in as_list(v)]
        return found

    def value(self, spell, path, lang):
        name, node, parents = self.lookup(spell, path)
        unit = UNITS[lang]
        owner = parents[-1][0] if parents else ""

        def attr(key):
            raw = next((v for k, v in node.items() if k.lower() == "@" + key), None)
            if raw is None:
                raise Missing(path)
            return number(raw)

        if owner == "channelingspell" and name == "totalduration":
            return f"{show(attr('effectinterval') * attr('effectcount'))} {unit['s']}"
        if owner in ("attributechangeovertime", "pulsingspell") and name in ("time", "totalduration"):
            return f"{show(attr('interval') * attr('count'))} {unit['s']}"
        if owner == "attributechangeovertime" and name == "totalchange":
            total = attr("change") * attr("count")
            return f"{show(total * 100)}%" if abs(total) <= 1 else show(total, 0)
        if owner == "knockback" and name == "duration":
            return f"{show(attr('distance') / attr('movespeed'))} {unit['s']}"
        shape = re.fullmatch(r"(\w+)_(start|max|end)", name)
        if shape:
            points = curve(next((v for k, v in node.items() if k.lower() == "@" + shape[1]), ""))
            if not points:
                raise Missing(path)
            picked = {"start": points[0], "end": points[-1], "max": max(points)}[shape[2]]
            return f"{show(picked)}°" if shape[1] == "angle" else f"{show(picked)} {unit['m']}"
        raw = attr(name)
        if owner == "resetcooldowns" and name == "amount":
            relative = str(node.get("@relative")).lower() == "true"
            return f"{show(raw * 100, 1)}%" if relative else f"{show(raw)} {unit['s']}"
        if owner == "ifcharge" and name == "value" and any(o == "directattributechange" for o, _ in parents):
            return show(raw, 0 if abs(raw) >= 10 else 1)
        if owner == "changeaggro" and name == "value":
            return show(raw)
        if name in SECONDS:
            return f"{show(raw)} {unit['s']}"
        if name in METRES:
            return f"{show(raw)} {unit['m']}"
        if name in COUNTS:
            return show(raw)
        if name in ("change", "damageabsorbed"):
            if any((k.lower() == "@effecttype" and v == "percent") for k, v in node.items()):
                return f"{show(raw * 100)}%"
            if raw == 0:
                raise Missing(f"{path}=0")
            if abs(raw) <= 1:
                return f"{show(raw * 100)}%"
            return show(raw, 0 if abs(raw) >= 10 else 1)
        if name in ("percentage", "amountpercent", "percent", "attributestealfactor", "ally_healingfactor", "ally_senthealing", "enemy_sentdamage", "ally_sentdamage", "ally_damagetakenfactor", "enemy_damagetakenfactor", "targetcountvaluebonusfactor"):
            return f"{show(raw * 100)}%"
        if name == "value" and owner in ("buff", "buffovertime", "iftargethealthpercentage", "ifownhealthpercentage"):
            if abs(raw) > 5:
                raise Missing(f"{path}={raw}")
            return f"{show(raw * 100, 1)}%"
        raise Missing(path + " ?")

    def resolve(self, spell, tag, lang):
        body = tag.strip("$")
        own = re.match(r"([A-Z][A-Z0-9_]+)\.(.+)", body) if tag.startswith("$$") else None
        return self.value(own[1], own[2], lang) if own else self.value(spell, body, lang)

    def describe(self, name, lang, problems):
        spell = self.spells[name]
        text = self.text(spell.get("@descriptionlocatag") or f"@SPELLS_{name}_DESC", lang) or ""
        block = (spell.get("locareferences") or {}).get("description") or {}
        references = [r["@tag"] for r in as_list(block.get("locareference"))]
        text = re.sub(r"\[/?[a-z]+\]", "", text).replace("[#]", "•")

        def fill(match):
            tag = match[0]
            try:
                if tag[0] == "{":
                    tag = references[int(tag[1:-1])]
                    if "$" not in tag:
                        return tag
                found = self.resolve(name, tag, lang)
                return found.replace(".", ",") if lang == "ru" else found
            except (Missing, IndexError, ValueError) as error:
                problems.append((name, lang, tag, str(error)))
                return "\0"

        text = re.sub(r"\${1,2}(?:\w+(?:\[\d+\])?\.)*\w+\$|\$\$(?:\w+(?:\[\d+\])?\.)+\w+|\{\d+\}", fill, text)
        lines = []
        for line in text.splitlines():
            if "\0" in line:
                line = " ".join(s for s in re.split(r"(?<=[.!?]) +", line) if "\0" not in s)
                if not line:
                    continue
            lines.append(line.rstrip())
        return re.sub(r"\n{3,}", "\n\n", "\n".join(lines)).strip().replace("%%", "%").replace("% кг", "%").replace("% kg", "%")


def main(source, target):
    data, problems = Data(Path(source)), []
    items, used = {}, {}
    for name, item in data.items.items():
        if "GATHERER" in name or "_TOOL_" in name:
            continue
        # Tier 4 is the first one with every weapon and armor piece
        if not re.match(r"T4_(MAIN|2H|HEAD|ARMOR|SHOES)_", name):
            continue
        rows = []
        for entry in data.item_spells(name):
            spell = entry["@uniquename"]
            if spell not in data.spells:
                continue
            passive = spell in data.passive
            slot = "P" if passive else {"1": "Q", "2": "W", "3": "E"}.get(entry.get("@slots"), "A")
            if re.match(r"T4_(HEAD|ARMOR|SHOES)_", name) and not passive:
                slot = "A"
            rows.append([slot, spell])
            used[spell] = True
        if rows:
            items[name] = rows

    skills = {}
    for name in sorted(used):
        spell = data.spells[name]
        tag = spell.get("@namelocatag") or f"@SPELLS_{name}"
        entry = {"passive": name in data.passive}
        for lang in LANGS:
            entry[f"name_{lang}"] = data.text(tag, lang)
            entry[f"description_{lang}"] = data.describe(name, lang, problems)
        if not entry["passive"]:
            for key, field in (("cooldown", "@recastdelay"), ("energy", "@energyusage"), ("cast_time", "@castingtime"), ("range", "@castrange")):
                entry[key] = number(spell[field]) if spell.get(field) else None
        if entry["name_en"]:
            skills[name] = entry

    Path(target).parent.mkdir(parents=True, exist_ok=True)
    Path(target).write_text(json.dumps({"items": items, "skills": skills}, ensure_ascii=False, indent=1, sort_keys=True) + "\n", encoding="utf-8")
    builder = SceneBuilder(data.spells)
    scenes = {name: builder.build(name) for name, skill in skills.items() if not skill["passive"]}
    Path(target).with_name("skill-scenes.json").write_text(json.dumps(scenes, separators=(",", ":"), sort_keys=True) + "\n", encoding="utf-8")
    print(f"{len(items)} items, {len(skills)} skills, {len(problems)} numbers not found")
    return problems


if __name__ == "__main__":
    for problem in main(*sys.argv[1:3]):
        print(*problem, file=sys.stderr)
