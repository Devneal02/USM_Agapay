import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";
import { fileURLToPath, URL } from "node:url";

export default defineConfig({
  plugins: [
    vue({
      template: {
        transformAssetUrls: {
          base: null,
          includeAbsolute: false,
        },
      },
    }),
    tailwindcss(),
  ],
  resolve: {
    alias: {
      "@": fileURLToPath(new URL("./src", import.meta.url)),
    },
  },
  server: {
    // Bind to all interfaces so it's reachable from the nginx proxy container
    host: '0.0.0.0',
    // Port inside the container (nginx reverse proxy maps :8088 → :80)
    port: 80,
    // Tell Vite what the *browser* uses to reach the HMR WebSocket.
    // Without this, Vite injects "ws://localhost:80" into the bundle
    // but the browser is connecting through nginx on :8088, causing
    // the HMR socket to silently fail every time.
    hmr: {
      host: '192.168.100.17',
      clientPort: 8088,
      protocol: 'ws',
    },
    proxy: {
      // These are only used when running Vite directly on localhost
      // (outside Docker). Inside Docker the nginx config handles routing.
      "/api": {
        target: "http://localhost:8001",
        changeOrigin: true,
        secure: false,
      },
      "/app": {
        target: "http://localhost:8080",
        changeOrigin: true,
        ws: true,
        secure: false,
      },
    },
  },
});
