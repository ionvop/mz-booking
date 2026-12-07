import { useForm } from '@inertiajs/react';

import { updateNotifications } from '@/actions/App/Http/Controllers/Profile/ProfileController';
import ToggleSwitch from '@/components/ui/ToggleSwitch';

type NotificationToggleProps = {
    enabled: boolean;
    email: string | null;
};

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function NotificationToggle({
    enabled,
    email,
}: NotificationToggleProps) {
    const form = useForm({
        notifications_enabled: enabled,
    });

    const hasValidEmail = email !== null && EMAIL_PATTERN.test(email);

    function toggle(checked: boolean): void {
        form.setData('notifications_enabled', checked);

        form.put(updateNotifications.url(), {
            preserveScroll: true,
            onError: () => form.setData('notifications_enabled', enabled),
        });
    }

    return (
        <div className="space-y-3">
            <ToggleSwitch
                checked={form.data.notifications_enabled}
                onChange={toggle}
                disabled={form.processing || !hasValidEmail}
                label="Email notifications for new bookings"
                description={
                    hasValidEmail
                        ? `Sends an email to ${email} for every new booking request.`
                        : 'Set a valid email in your profile to receive booking notifications.'
                }
            />

            {form.errors.notifications_enabled && (
                <p className="text-xs text-[#991b1b]">
                    {form.errors.notifications_enabled}
                </p>
            )}
        </div>
    );
}
