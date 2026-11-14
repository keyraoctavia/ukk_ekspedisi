import {
    createIcons, LayoutDashboard, Package, Truck, Users, UserCog, Wallet, Receipt,
    BarChart3, Tags, Search, Plus, Pencil, Ban, KeyRound, LogOut, Menu, X,
    ChevronDown, CheckCircle2, AlertTriangle, FileText, Printer, MapPin, Phone, Contact,
} from 'lucide';

const ikon = {
    LayoutDashboard, Package, Truck, Users, UserCog, Wallet, Receipt, BarChart3, Tags,
    Search, Plus, Pencil, Ban, KeyRound, LogOut, Menu, X, ChevronDown, CheckCircle2,
    AlertTriangle, FileText, Printer, MapPin, Phone, Contact,
};

export function renderIkon() { createIcons({ icons: ikon }); }
window.renderIkon = renderIkon;      // dipanggil ulang setelah konten dinamis