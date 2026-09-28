import { createApp, h } from 'vue';
import { createPinia } from 'pinia';
import DragDropZone from '../../src/components/animations/DragDropZone.vue';
import TicketDiscussion from '../../src/components/TicketDiscussion.vue';
import { useAuthStore } from '../../src/stores/auth';
import '../../src/styles/app.css';

const pinia = createPinia();
const user = { id: 1, name: 'Preview Tester', role: 'client', permissions: ['tickets.add.attachments'] };
const kind = new URLSearchParams(location.search).get('kind') || 'pdf';
const mime = { pdf: 'application/pdf', docx: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', png: 'image/png' }[kind];
const discussion = new URLSearchParams(location.search).has('discussion');
const app = createApp({ render: () => h('main', { style: 'padding:24px;max-width:900px;margin:auto' }, [
  h('h1', discussion ? 'Ticket discussion attachments' : 'Ticket creation attachments'),
  discussion ? h(TicketDiscussion, { ticketId: 'preview-ticket', attachments: [{
    id: 1, original_name: `preview.${kind}`, mime_type: mime, size_bytes: 1000,
    created_at: '2026-09-01T08:00:00Z', user,
  }] }) : h(DragDropZone, { multiple: true }),
]) });
app.use(pinia);
useAuthStore(pinia).user = user;
app.mount('#app');
