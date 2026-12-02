import { cpSync, mkdirSync } from "node:fs";
import { fileURLToPath } from "node:url";

// One production source for Laravel and Angular. Run before serving or building Angular.
const source = fileURLToPath(
    new URL("../public/brand/campus-agro/", import.meta.url),
);
const target = fileURLToPath(
    new URL("../frontend/public/brand/campus-agro/", import.meta.url),
);
mkdirSync(target, { recursive: true });
cpSync(source, target, { recursive: true });
console.log("Identidad CAMPUS AGRO sincronizada para Angular.");
