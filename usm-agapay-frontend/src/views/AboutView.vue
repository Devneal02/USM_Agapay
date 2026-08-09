<template>
  <div class="max-w-[1200px] mx-auto pb-8 sm:pb-12 space-y-12 sm:space-y-16">
    <!-- Hero -->
    <section
      class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500/10 via-emerald-500/5 to-background border border-border/60 p-8 sm:p-12 md:p-16"
    >
      <div
        class="absolute top-0 right-0 w-64 h-64 bg-emerald-500/5 rounded-full -translate-y-1/2 translate-x-1/2 blur-3xl"
      />
      <div
        class="absolute bottom-0 left-0 w-48 h-48 bg-emerald-500/5 rounded-full translate-y-1/2 -translate-x-1/2 blur-3xl"
      />
      <div
        class="relative flex flex-col md:flex-row items-center gap-6 md:gap-10"
      >
        <div
          class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl bg-white shadow-lg border border-border/60 flex items-center justify-center p-3 shrink-0"
        >
          <img
            :src="logoLightUrl || '/logo.png'"
            alt="USM Agapay"
            class="w-full h-full object-contain"
          />
        </div>
        <div class="flex-1 text-center md:text-left">
          <div
            class="flex flex-wrap items-center justify-center md:justify-start gap-2 mb-3"
          >
            <h1
              class="text-2xl sm:text-3xl font-bold text-foreground tracking-tight"
            >
              About {{ siteName || "USM Agapay" }}
            </h1>
            <span
              class="px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-xs font-semibold border border-emerald-500/20"
              >v1.0.0</span
            >
          </div>
          <p
            class="text-sm sm:text-base text-muted-foreground leading-relaxed max-w-3xl"
          >
            USM Agapay is a web-based ticket management and service delivery
            platform developed for the University of Southern Mindanao. It
            streamlines service requests, enhances communication between
            stakeholders, and promotes transparency, accountability, and
            efficiency across university offices.
          </p>
        </div>
      </div>
    </section>

    <!-- Mission & Vision -->
    <section class="grid md:grid-cols-2 gap-6">
      <div
        class="rounded-2xl border border-border/60 bg-card p-6 sm:p-8 shadow-sm"
      >
        <div
          class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4"
        >
          <Target :size="22" />
        </div>
        <h2 class="text-lg font-bold text-foreground mb-3">Mission</h2>
        <p class="text-sm sm:text-base text-muted-foreground leading-relaxed">
          Provide an efficient, transparent, and accessible digital platform for
          managing university service requests while supporting quality public
          service.
        </p>
      </div>
      <div
        class="rounded-2xl border border-border/60 bg-card p-6 sm:p-8 shadow-sm"
      >
        <div
          class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4"
        >
          <Eye :size="22" />
        </div>
        <h2 class="text-lg font-bold text-foreground mb-3">Vision</h2>
        <p class="text-sm sm:text-base text-muted-foreground leading-relaxed">
          To become the University's trusted digital platform for transparent,
          accountable, and citizen-centered service delivery.
        </p>
      </div>
    </section>

    <!-- Development Team -->
    <section>
      <div class="text-center mb-8">
        <h2 class="text-xl font-bold text-foreground">
          Meet the Development Team
        </h2>
        <p class="text-sm text-muted-foreground mt-1 max-w-2xl mx-auto">
          USM Agapay was designed and developed by Bachelor of Science in
          Computer Science students from the University of Southern Mindanao.
        </p>
      </div>
      <div class="grid sm:grid-cols-2 gap-6">
        <div
          v-for="member in team"
          :key="member.name"
          class="rounded-2xl border border-border/60 bg-card p-6 shadow-sm hover:shadow-lg transition-all duration-300"
        >
          <div class="flex flex-col items-center text-center">
            <div
              class="w-24 h-24 sm:w-28 sm:h-28 rounded-full border-2 border-border/60 shadow-sm overflow-hidden mb-4 shrink-0"
            >
              <img
                v-if="member.image && !member.imgError"
                :src="member.image"
                :alt="member.name"
                class="w-full h-full object-cover"
                @error="member.imgError = true"
              />
              <div
                v-else
                class="w-full h-full bg-muted flex items-center justify-center"
              >
                <span class="text-lg font-bold text-muted-foreground">{{
                  member.initials
                }}</span>
              </div>
            </div>

            <h3 class="text-base font-bold text-foreground">
              {{ member.name }}
            </h3>
            <span
              class="px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-xs font-semibold inline-block mb-2"
              >{{ member.role }}</span
            >

            <p class="text-sm text-muted-foreground/80 leading-relaxed">
              {{ member.description }}
            </p>
            <div class="flex items-center gap-2 mt-4">
              <a
                v-if="member.github"
                :href="member.github"
                target="_blank"
                rel="noopener noreferrer"
                class="p-2.5 rounded-lg text-muted-foreground hover:text-foreground hover:bg-muted transition-colors"
                title="GitHub"
              >
                <Github :size="20" />
              </a>
              <a
                v-if="member.linkedin"
                :href="member.linkedin"
                target="_blank"
                rel="noopener noreferrer"
                class="p-2.5 rounded-lg text-muted-foreground hover:text-foreground hover:bg-muted transition-colors"
                title="LinkedIn"
              >
                <Linkedin :size="20" />
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { Target, Eye, Github, Linkedin } from "lucide-vue-next";
import { useSiteSettings } from "@/composables/useSiteSettings";

const { siteName, logoLightUrl, fetchSettings } = useSiteSettings();
onMounted(fetchSettings);

const team = ref([
  {
    name: "Nelann Lloyd Sabando",
    role: "Lead Developer",
    program: "Bachelor of Science in Computer Science",
    institution: "University of Southern Mindanao",
    description:
      "Responsible for backend development, API design and implementation, DevOps, and overall system planning. Designed the system architecture, backend structure, database integration, and core technical foundations of the platform.",
    image: "",
    github: "https://github.com/Devneal02",
    linkedin: "https://www.linkedin.com/in/nelann-lloyd-sabando-2bb5a2344",
  },
  {
    name: "Zaldy Mar Ybañez",
    role: "Full Stack Developer",
    program: "Bachelor of Science in Computer Science",
    institution: "University of Southern Mindanao",
    description:
      "Responsible for full-stack development across the frontend and backend, as well as the visual identity and branding of the system. Implemented user-facing features and contributed to the system's branding, including the logo, visual elements, and overall presentation.",
    image: "",
    github: "https://github.com/Mista-Zam",
    linkedin: "https://www.linkedin.com/in/zaldy-mar-ybañez-98347a311/",
  },
  {
    name: "Mark Laurence Abdina",
    role: "Full Stack Developer",
    program: "Bachelor of Science in Computer Science",
    institution: "University of Southern Mindanao",
    description:
      "Responsible for quality assurance, full-stack development, testing, debugging, and resolving system errors. Conducted functional testing, identified issues across the system, and implemented fixes to improve stability, reliability, and overall code quality.",
    image: "",
    github: "https://github.com/Baux25",
    linkedin: "https://www.usm.edu.ph/",
  },
  {
    name: "Russel Jhon Buisan",
    role: "Full Stack Developer",
    program: "Bachelor of Science in Computer Science",
    institution: "University of Southern Mindanao",
    description:
      "Responsible for frontend development and integration of middleware and infrastructure components. Worked on Docker-based deployment and environment configuration, middleware integration, and frontend features to ensure the different system components work together properly.",
    image: "",
    github: "https://github.com/De1m0z",
    linkedin: "https://www.usm.edu.ph/",
  },
]);

function resolveImage(filename) {
  try {
    return new URL(`/images/${filename}`, import.meta.url).href;
  } catch {
    return "";
  }
}

const imageMap = {
  "Nelann Lloyd Sabando": "Nelann Lloyd Sabando.png",
  "Zaldy Mar Ybañez": "ZALDY MAR C. YBAÑEZ (1).png",
  "Mark Laurence Abdina": "Mark Laurence T. Abdina.jpg",
  "Russel Jhon Buisan": "Russel Jhon Buisan.jpg",
};

team.value.forEach((m) => {
  const file = imageMap[m.name];
  if (file) {
    m.image = resolveImage(file);
  }
  m.imgError = false;
  m.initials = m.name
    .split(" ")
    .map((n) => n[0])
    .join("")
    .substring(0, 2)
    .toUpperCase();
});
</script>
