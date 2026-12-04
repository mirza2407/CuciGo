import Alpine from 'alpinejs';
import {
    ArrowDownToLine, ArrowLeft, ArrowRight, Bell, CalendarClock, ChartNoAxesCombined,
    Check, ChevronRight, Circle, CircleCheck, CirclePlus, ClipboardCheck, ClipboardList, Clock, Droplets, FileSpreadsheet, FileText, History, Inbox,
    LayoutDashboard, ListChecks, ListFilter, LogIn, LogOut, Menu, PackageCheck, Printer, QrCode, Receipt,
    RefreshCw, ScanLine, Search, Shirt, Sparkles, Sun, Tags, TrendingUp, TriangleAlert, UserRound, Users, Video, Waves,
    Wallet, X, ShieldCheck,
    createIcons,
} from 'lucide';
import { orderWizard } from './order-wizard';
import { qrScanner } from './qr-scanner';

createIcons({
    nameAttr: 'data-cucigo-icon',
    icons: {
        ArrowDownToLine, ArrowLeft, ArrowRight, Bell, CalendarClock, ChartNoAxesCombined,
        Check, ChevronRight, Circle, CircleCheck, CirclePlus, ClipboardCheck, ClipboardList, Clock, Droplets, FileSpreadsheet, FileText, History, Inbox,
        LayoutDashboard, ListChecks, ListFilter, LogIn, LogOut, Menu, PackageCheck, Printer, QrCode, Receipt,
        RefreshCw, ScanLine, Search, Shirt, Sparkles, Sun, Tags, TrendingUp, TriangleAlert, UserRound, Users, Video, Waves,
        Wallet, X, ShieldCheck,
    },
});

Alpine.data('navigation', () => ({
    open: false,
    showDrawer() {
        this.$refs.drawer.showModal();
        this.open = true;
    },
    drawerClosed() {
        this.open = false;
        this.$refs.opener.focus();
    },
}));
Alpine.data('orderWizard', orderWizard);
Alpine.data('qrScanner', qrScanner);
Alpine.start();

for (const control of document.querySelectorAll('[data-print]')) {
    control.addEventListener('click', () => window.print());
}

if (document.querySelector('[data-owner-chart]')) {
    import('./owner-charts.js');
}
