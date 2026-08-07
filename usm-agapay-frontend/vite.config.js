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
  optimizeDeps: {
    // Pre-bundle heavy third-party deps so Vite serves one cached module
    // instead of hundreds of raw source files. Includes the dynamically
    // imported packages (pdfjs-dist, docx-preview, html2canvas) that miss
    // Vite's automatic static-import discovery.
    include: [
      'pdfjs-dist',
      'docx-preview',
      'html2canvas',
      'lucide-vue-next',
      'primevue',
      '@primevue/themes',
      'axios',
    ],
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
    // Override per environment with VITE_HMR_HOST (e.g. the machine's LAN
    // IP) when accessing the app from another device.
    hmr: {
      host: process.env.VITE_HMR_HOST ?? '127.0.0.1',
      clientPort: 8088,
      protocol: 'ws',
    },
    // inotify events don't propagate across the WSL2/Docker filesystem
    // boundary on Windows, so poll for changes instead of relying on them.
    watch: {
      usePolling: true,
      interval: 200,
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
  build: {
    // Split stable third-party code into cacheable chunks so the browser
    // keeps them across deployments. pdfjs-dist is already split by its
    // dynamic import; this groups the rest by library.
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (!id.includes('node_modules')) return;
          if (id.includes('pdfjs-dist')) return 'pdfjs';
          if (id.includes('lucide-vue-next')) return 'lucide';
          if (id.includes('primevue') || id.includes('@primevue')) return 'primevue';
          if (id.includes('axios')) return 'axios';
          if (id.includes('vue') || id.includes('pinia') || id.includes('vue-router')) return 'vue';
          return 'vendor';
        },
      },
    },
  },
});
