import { spawn } from "node:child_process";
import { fileURLToPath } from "node:url";
import path from "node:path";

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const children = [];
let stopping = false;
const usesProcessGroups = process.platform !== "win32";
const production = process.argv.includes("--production");

function start(name, command, args, cwd) {
  const child = spawn(command, args, {
    cwd: path.join(root, cwd),
    env: process.env,
    stdio: ["inherit", "pipe", "pipe"],
    detached: usesProcessGroups,
  });

  const forward = (stream, destination) => {
    let remainder = "";
    stream.on("data", (chunk) => {
      const lines = (remainder + chunk.toString()).split(/\r?\n/);
      remainder = lines.pop() ?? "";
      for (const line of lines) destination.write(`[${name}] ${line}\n`);
    });
    stream.on("end", () => {
      if (remainder) destination.write(`[${name}] ${remainder}\n`);
    });
  };

  forward(child.stdout, process.stdout);
  forward(child.stderr, process.stderr);
  child.on("exit", (code, signal) => {
    if (stopping) return;
    console.error(`[${name}] stopped unexpectedly (${signal ?? `exit ${code}`}).`);
    shutdown(code || 1);
  });
  children.push(child);
}

function shutdown(exitCode = 0) {
  if (stopping) return;
  stopping = true;
  for (const child of children) {
    if (child.killed || !child.pid) continue;
    try {
      if (usesProcessGroups) process.kill(-child.pid, "SIGTERM");
      else child.kill("SIGTERM");
    } catch (error) {
      if (error?.code !== "ESRCH") console.error(`Failed to stop process ${child.pid}:`, error);
    }
  }
  setTimeout(() => process.exit(exitCode), 500).unref();
}

process.on("SIGINT", () => shutdown(0));
process.on("SIGTERM", () => shutdown(0));

console.log(`Starting Prestigious City Reborn ${production ? "production" : "development"} services…`);
start("api", "php", ["artisan", "serve", "--host=127.0.0.1", "--port=8000"], "apps/api");
start("queue", "php", ["artisan", "queue:work", "--sleep=2", "--tries=3"], "apps/api");
start("scheduler", "php", ["artisan", "schedule:work"], "apps/api");
start("web", "bun", ["run", production ? "start" : "dev", "--", "--hostname", "127.0.0.1", "--port", "3000"], "apps/web");
