import { useI18n } from '@/composables/useI18n';
import { useAuthStore } from '@/stores/auth';

export function useNotificationFormat() {
  const { t } = useI18n();
  const authStore = useAuthStore();

  const formatNotification = (notification) => {
    if (!notification) return { title: '', message: '' };

    // 1. Determine role context
    const role = authStore.user?.role || 'client';

    // Role mapping
    let roleKey = 'client';
    if (role === 'system_admin') roleKey = 'system_admin';
    else if (role === 'office_admin') roleKey = 'office_admin';
    else if (role === 'service_staff') roleKey = 'staff';

    // 2. Identify the action key
    let actionKey = (notification.data?.action ?? notification.type ?? '').toLowerCase().replace(/\./g, '_');

    // Mappings for specific backend event strings to our locale schema
    // Since some events might have different statuses triggering them, we can refine based on status.
    const status = notification.data?.status;

    if (actionKey === 'ticket_status_updated') {
      if (status === 'pending_client_response') actionKey = 'pending_client_response';
      else if (status === 'resolved') actionKey = 'ticket_resolved';
      else if (status === 'waiting_for_evaluation') actionKey = 'evaluation_required';
      else if (status === 'closed') actionKey = 'ticket_closed';
      else if (status === 'cancelled') actionKey = 'ticket_cancelled';
    }

    if (actionKey === 'ticket_attachments_added') {
      actionKey = 'ticket_commented'; // Fallback to comment update pattern
    }

    if (actionKey === 'ticket_created') {
      actionKey = 'ticket_opened';
    }
    
    // We only have specific keys, so let's check if the translation exists.
    const titlePath = `notifications.${roleKey}.${actionKey}.title`;
    const messagePath = `notifications.${roleKey}.${actionKey}.message`;

    // 3. Extract variables for interpolation
    const titleVar = notification.data?.title || 'Unknown Ticket';
    const serviceVar = notification.data?.payload?.service || 'Service';
    const priorityRaw = notification.data?.payload?.priority;
    const priorityVar = priorityRaw ? priorityRaw.charAt(0).toUpperCase() + priorityRaw.slice(1) : 'Normal';
    const reasonVar = notification.data?.payload?.reason || 'No reason provided';
    
    let title = '';
    let message = '';

    const resolvedTitle = t(titlePath, {
      title: titleVar,
      service: serviceVar,
      priority: priorityVar,
      reason: reasonVar,
    });

    if (resolvedTitle && resolvedTitle !== titlePath) {
      title = resolvedTitle;
      message = t(messagePath, {
        title: titleVar,
        service: serviceVar,
        priority: priorityVar,
        reason: reasonVar,
      });
    } else {
      // Fallback if no specific translation rule exists
      title = notification.data?.title ?? 'Notification';
      
      // We will try the old fallback logic just in case we missed a mapping.
      if (notification.data?.ticket_id && notification.data?.status) {
        let act = t(`status.${actionKey}`);
        if (act === `status.${actionKey}`) act = actionKey;
        message = t('notifications.summary.withStatus', { 
          action: act, 
          status: '' 
        }).trim();
      } else {
        message = actionKey;
      }
    }

    return { title, message };
  };

  return { formatNotification };
}
