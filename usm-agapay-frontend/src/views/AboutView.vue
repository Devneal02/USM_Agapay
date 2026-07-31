<template>
  <div class="max-w-[1200px] mx-auto py-8 sm:py-12 space-y-12 sm:space-y-16">
    <!-- Hero -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary/10 via-primary/5 to-background border border-border/60 p-8 sm:p-12 md:p-16">
      <div class="absolute top-0 right-0 w-64 h-64 bg-primary/5 rounded-full -translate-y-1/2 translate-x-1/2 blur-3xl" />
      <div class="absolute bottom-0 left-0 w-48 h-48 bg-primary/5 rounded-full translate-y-1/2 -translate-x-1/2 blur-3xl" />
      <div class="relative flex flex-col md:flex-row items-center gap-6 md:gap-10">
        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl bg-white shadow-lg border border-border/60 flex items-center justify-center p-3 shrink-0">
          <img :src="logoLightUrl || '/logo.png'" alt="USM Agapay" class="w-full h-full object-contain" />
        </div>
        <div class="flex-1 text-center md:text-left">
          <div class="flex flex-wrap items-center justify-center md:justify-start gap-2 mb-3">
            <h1 class="text-2xl sm:text-3xl font-bold text-foreground tracking-tight">About {{ siteName || 'USM Agapay' }}</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-primary/10 text-primary text-xs font-semibold border border-primary/20">v1.0.0</span>
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 text-xs font-semibold border border-emerald-200 dark:border-emerald-800">ARTA Compliant</span>
          </div>
          <p class="text-sm sm:text-base text-muted-foreground leading-relaxed max-w-3xl">
            USM Agapay is a web-based ARTA-compliant ticket management and service delivery platform developed for the University of Southern Mindanao. It streamlines service requests, enhances communication between stakeholders, and promotes transparency, accountability, and efficiency across university offices.
          </p>
        </div>
      </div>
    </section>

    <!-- Mission & Vision -->
    <section class="grid md:grid-cols-2 gap-6">
      <div class="rounded-2xl border border-border/60 bg-card p-6 sm:p-8 shadow-sm">
        <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center mb-4">
          <Target :size="22" />
        </div>
        <h2 class="text-lg font-bold text-foreground mb-3">Mission</h2>
        <p class="text-sm sm:text-base text-muted-foreground leading-relaxed">
          Provide an efficient, transparent, and accessible digital platform for managing university service requests while supporting quality public service.
        </p>
      </div>
      <div class="rounded-2xl border border-border/60 bg-card p-6 sm:p-8 shadow-sm">
        <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center mb-4">
          <Eye :size="22" />
        </div>
        <h2 class="text-lg font-bold text-foreground mb-3">Vision</h2>
        <p class="text-sm sm:text-base text-muted-foreground leading-relaxed">
          To become the University's trusted digital platform for transparent, accountable, and citizen-centered service delivery.
        </p>
      </div>
    </section>

    <!-- Key Features -->
    <section>
      <div class="text-center mb-8">
        <h2 class="text-xl font-bold text-foreground">Key Features</h2>
        <p class="text-sm text-muted-foreground mt-1">Core capabilities that power USM Agapay</p>
      </div>
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div v-for="feature in features" :key="feature.name" class="rounded-xl border border-border/60 bg-card p-5 shadow-sm hover:shadow-md hover:border-primary/30 transition-all duration-300">
          <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center mb-3">
            <component :is="feature.icon" :size="20" />
          </div>
          <h3 class="text-sm font-semibold text-foreground mb-1">{{ feature.name }}</h3>
          <p class="text-xs sm:text-sm text-muted-foreground leading-relaxed">{{ feature.description }}</p>
        </div>
      </div>
    </section>

    <!-- Development Team -->
    <section>
      <div class="text-center mb-8">
        <h2 class="text-xl font-bold text-foreground">Meet the Development Team</h2>
        <p class="text-sm text-muted-foreground mt-1 max-w-2xl mx-auto">
          USM Agapay was designed and developed by Bachelor of Science in Computer Science students from the University of Southern Mindanao.
        </p>
      </div>
      <div class="grid sm:grid-cols-2 gap-6">
        <div v-for="member in team" :key="member.name" class="rounded-2xl border border-border/60 bg-card p-6 shadow-sm hover:shadow-lg transition-all duration-300">
          <div class="flex flex-col items-center text-center">
            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-full border-2 border-border/60 shadow-sm overflow-hidden mb-4 shrink-0">
              <img
                v-if="member.image && !member.imgError"
                :src="member.image"
                :alt="member.name"
                class="w-full h-full object-cover"
                @error="member.imgError = true"
              />
              <div v-else class="w-full h-full bg-muted flex items-center justify-center">
                <span class="text-lg font-bold text-muted-foreground">{{ member.initials }}</span>
              </div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-primary/10 text-primary text-xs font-semibold inline-block mb-2">{{ member.role }}</span>
            <h3 class="text-base font-bold text-foreground">{{ member.name }}</h3>
            <p class="text-sm text-muted-foreground">{{ member.position }}</p>
            <p class="text-xs text-muted-foreground/70">{{ member.program }}</p>
            <p class="text-xs text-muted-foreground/70 mb-3">{{ member.institution }}</p>
            <p class="text-sm text-muted-foreground/80 leading-relaxed">{{ member.description }}</p>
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

    <!-- Project Information -->
    <section class="rounded-2xl border border-border/60 bg-card p-6 sm:p-8 shadow-sm">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
          <FileText :size="20" />
        </div>
        <div>
          <h2 class="text-lg font-bold text-foreground">Project Information</h2>
        </div>
      </div>
      <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-3 text-sm">
        <div v-for="info in projectInfo" :key="info.label" class="flex flex-col gap-0.5">
          <dt class="text-muted-foreground text-xs font-medium">{{ info.label }}</dt>
          <dd class="text-foreground font-semibold">{{ info.value }}</dd>
        </div>
      </dl>
    </section>

    <!-- Acknowledgement -->
    <section class="rounded-2xl border border-border/60 bg-gradient-to-br from-primary/5 to-background p-6 sm:p-8 shadow-sm">
      <div class="flex items-center gap-3 mb-4">
        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
          <Heart :size="20" />
        </div>
        <h2 class="text-lg font-bold text-foreground">Acknowledgement</h2>
      </div>
      <p class="text-sm sm:text-base text-muted-foreground leading-relaxed">
        The development team extends its sincere gratitude to the University of Southern Mindanao, the College of Engineering and Information Technology, the faculty members, research advisers, and everyone who contributed to the successful development of USM Agapay. This project reflects the team's commitment to leveraging technology to improve transparency, accountability, and service excellence throughout the University.
      </p>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import {
  Target,
  Eye,
  Ticket,
  ClipboardList,
  Building2,
  Bell,
  BarChart3,
  Activity,
  Shield,
  FileSearch,
  CheckCheck,
  FileText,
  Heart,
  Github,
  Linkedin,
} from 'lucide-vue-next';
import { useSiteSettings } from "@/composables/useSiteSettings";

const { siteName, logoLightUrl, fetchSettings } = useSiteSettings();
onMounted(fetchSettings);

const features = [
  { name: 'Digital Ticket Submission', description: 'Submit service requests online with detailed descriptions and file attachments.', icon: Ticket },
  { name: 'Ticket Tracking', description: 'Track the real-time status of your service requests from submission to resolution.', icon: ClipboardList },
  { name: 'Office Assignment', description: 'Tickets are automatically routed to the appropriate office for efficient handling.', icon: Building2 },
  { name: 'Real-time Notifications', description: 'Receive instant updates on ticket status changes and new assignments.', icon: Bell },
  { name: 'Reports & Analytics', description: 'Comprehensive analytics and reports for data-driven decision making.', icon: BarChart3 },
  { name: 'Office Performance Monitoring', description: 'Monitor office performance metrics and service delivery efficiency.', icon: Activity },
  { name: 'Role-Based Access Control', description: 'Granular permissions ensure secure access based on user roles.', icon: Shield },
  { name: 'Audit Logs', description: 'Complete audit trail of all system activities for accountability.', icon: FileSearch },
  { name: 'ARTA-Compliant Workflow', description: 'Built-in compliance with ARTA standards for streamlined government service delivery.', icon: CheckCheck },
];

const projectInfo = [
  { label: 'Project', value: 'USM Agapay' },
  { label: 'Institution', value: 'University of Southern Mindanao' },
  { label: 'College', value: 'College of Engineering and Information Technology' },
  { label: 'Program', value: 'Bachelor of Science in Computer Science' },
  { label: 'Development Team', value: 'BS Computer Science Interns' },
  { label: 'Version', value: '1.0.0' },
];

const team = ref([
  {
    name: 'Nelann Lloyd Sabando',
    position: 'Lead Developer',
    role: 'Lead Developer',
    program: 'Bachelor of Science in Computer Science',
    institution: 'University of Southern Mindanao',
    description: 'Led the overall planning, architecture, and development of USM Agapay. Responsible for overseeing the project\'s technical direction, coordinating feature implementation, ensuring code quality, and maintaining the scalability, reliability, and ARTA-compliant standards of the platform.',
    image: '',
    github: 'https://github.com/Devneal02',
    linkedin: 'https://www.linkedin.com/in/nelann-lloyd-sabando-2bb5a2344',
  },
  {
    name: 'Zaldy Mar Ybañez',
    position: 'Full Stack Developer',
    role: 'Full Stack Developer',
    program: 'Bachelor of Science in Computer Science',
    institution: 'University of Southern Mindanao',
    description: 'Contributed to frontend and backend development, implementing system features, integrating APIs and databases, improving user experience, and ensuring reliable functionality across the application.',
    image: '',
    github: 'https://github.com/Mista-Zam',
    linkedin: 'https://www.linkedin.com/in/zaldy-mar-ybañez-98347a311/',
  },
  {
    name: 'Mark Laurence Abdina',
    position: 'Full Stack Developer',
    role: 'Full Stack Developer',
    program: 'Bachelor of Science in Computer Science',
    institution: 'University of Southern Mindanao',
    description: 'Assisted in developing application modules, backend services, database integration, and feature implementation while contributing to testing, optimization, and overall software quality.',
    image: '',
    github: 'https://github.com/Baux25',
    linkedin: 'https://www.usm.edu.ph/',
  },
  {
    name: 'Russel Jhon Buisan',
    position: 'Full Stack Developer',
    role: 'Full Stack Developer',
    program: 'Bachelor of Science in Computer Science',
    institution: 'University of Southern Mindanao',
    description: 'Started the initial structure and flow of the system. Contributed to feature implementation, interface enhancements, testing, debugging, and technical improvements while collaborating with the team to deliver a responsive, stable, and user-friendly platform.',
    image: '',
    github: 'https://github.com/De1m0z',
    linkedin: 'https://www.usm.edu.ph/',
  },
]);

function resolveImage(filename) {
  try {
    return new URL(`/images/${filename}`, import.meta.url).href;
  } catch {
    return '';
  }
}

const imageMap = {
  'Nelann Lloyd Sabando': 'Nelann Lloyd Sabando.png',
  'Zaldy Mar Ybañez': 'ZALDY MAR C. YBAÑEZ (1).png',
  'Mark Laurence Abdina': 'Mark Laurence T. Abdina.jpg',
  'Russel Jhon Buisan': 'Russel Jhon Buisan.jpg',
};

team.value.forEach((m) => {
  const file = imageMap[m.name];
  if (file) {
    m.image = resolveImage(file);
  }
  m.imgError = false;
  m.initials = m.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
});
</script>
