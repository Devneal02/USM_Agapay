import { defineConfig, loadEnv } from "vite";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";
import { fileURLToPath, URL } from "node:url";

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");

  return {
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
      include: [
        "pdfjs-dist",
        "docx-preview",
        "html2canvas",
        "lucide-vue-next",
        "primevue",
        "@primevue/themes",
        "axios",
      ],
    },
    server: {
      host: "0.0.0.0",
      port: 80,
      allowedHosts: env.VITE_ALLOWED_HOST
        ? env.VITE_ALLOWED_HOST.split(",")
            .map((h) => h.trim())
            .filter(Boolean)
        : [],
      hmr: {
        host: env.VITE_HMR_HOST || "127.0.0.1",
        protocol: env.VITE_HMR_PROTOCOL || "ws",
        clientPort: Number(env.VITE_HMR_PORT || 8088),
      },
      watch: {
        usePolling: true,
        interval: 200,
      },
      proxy: {
        "/api": {
          target: env.API_PROXY_TARGET || "http://127.0.0.1:8001",
          changeOrigin: true,
          secure: false,
        },
        "/app": {
          target: env.REVERB_PROXY_TARGET || "http://127.0.0.1:8080",
          changeOrigin: true,
          ws: true,
          secure: false,
        },
      },
    },
    build: {
      rollupOptions: {
        output: {
          manualChunks(id) {
            if (!id.includes("node_modules")) return;
            if (id.includes("pdfjs-dist")) return "pdfjs";
            if (id.includes("lucide-vue-next")) return "lucide";
            if (id.includes("primevue") || id.includes("@primevue"))
              return "primevue";
            if (id.includes("axios")) return "axios";
            if (
              id.includes("vue") ||
              id.includes("pinia") ||
              id.includes("vue-router")
            )
              return "vue";
            return "vendor";
          },
        },
      },
    },
  };
});
