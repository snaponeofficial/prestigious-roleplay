const configuredFiveMUrl = process.env.NEXT_PUBLIC_FIVEM_CONNECT_URL?.trim() ?? "";

/** Convert a join code, cfx.re URL, or address into a FiveM app link. */
export function normalizeFiveMConnectUrl(value: string): string {
  const destination = value.trim().replace(/^['"]|['"]$/g, "");

  if (!destination) return "/server/status";
  if (destination.startsWith("/")) return destination;
  if (/^fivem:\/\//i.test(destination)) return destination;

  const cfxJoinUrl = destination.match(/^(?:https?:\/\/)?cfx\.re\/join\/([a-z0-9]+)\/?$/i);
  if (cfxJoinUrl) return `fivem://connect/cfx.re/join/${cfxJoinUrl[1]}`;

  if (/^[a-z0-9]+$/i.test(destination)) {
    return `fivem://connect/cfx.re/join/${destination}`;
  }

  return `fivem://connect/${destination}`;
}

export const fivemConnectUrl = normalizeFiveMConnectUrl(configuredFiveMUrl);
