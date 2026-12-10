const canvas = document.getElementById("avatar");
const context = canvas.getContext("2d", { alpha: false });
const resource = typeof GetParentResourceName === "function" ? GetParentResourceName() : "pr_websync";

async function respond(endpoint, body = {}) {
  await fetch(`https://${resource}/${endpoint}`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) });
}

window.addEventListener("message", ({ data }) => {
  if (data?.action !== "captureAvatar" || !data.imageUrl) return;
  const image = new Image();
  image.crossOrigin = "anonymous";
  image.onload = async () => {
    try {
      context.fillStyle = "#15131a";
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.imageSmoothingEnabled = true;
      context.imageSmoothingQuality = "high";
      context.drawImage(image, 0, 0, canvas.width, canvas.height);
      await respond("avatarReady", { imageData: canvas.toDataURL("image/jpeg", 0.9) });
    } catch {
      await respond("avatarFailed");
    }
  };
  image.onerror = () => respond("avatarFailed");
  image.src = data.imageUrl;
});
