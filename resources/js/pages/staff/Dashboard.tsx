import AppShell from '@/components/AppShell';
import AdminDashboard, {
    type DashboardProps,
} from '@/pages/admin/Dashboard';

export default function Dashboard(props: DashboardProps) {
    return <AdminDashboard {...props} />;
}

Dashboard.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
