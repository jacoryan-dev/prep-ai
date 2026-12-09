import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Check, CheckCircle2, CircleAlert, ClipboardList, Eye, EyeOff, History, LayoutDashboard, LogOut, Plus, Scale, Layers3, type LucideIcon } from 'lucide-react';
import { useState, type ButtonHTMLAttributes, type InputHTMLAttributes, type ReactNode } from 'react';
import type { HistoryRow, Shared } from '../types';

export const number = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 2 });
export const date = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'America/Fortaleza' });
export const duration = (seconds: number) => seconds < 60 ? `${seconds} s` : `${Math.floor(seconds / 60)} min${seconds % 60 ? ` ${seconds % 60} s` : ''}`;
export const letter = (value: number) => String.fromCharCode(64 + value);

export function Brand({ light = false }: { light?: boolean }) {
    return <span className={`brand ${light ? 'brand-light' : ''}`}><span className="brand-icon"><Scale size={22} strokeWidth={2} /></span><span>Prep<span className="brand-accent">AI</span></span></span>;
}

export function Layout({ title, children }: { title: string; children: ReactNode }) {
    const { props: { auth, flashNotice }, url } = usePage<Shared>();
    const user = auth.user!;
    const admin = user.role === 'admin';
    const inAdmin = url.startsWith('/admin');
    const groups = [
        ...(admin ? [{ label: 'ADMINISTRAÇÃO', links: [{ href: '/admin', title: 'Catálogo', Icon: Layers3, active: inAdmin }] }] : []),
        { label: 'ESTUDOS', links: [
            { href: '/inicio', title: 'Visão geral', Icon: LayoutDashboard, active: url === '/inicio' },
            { href: '/simulados/novo', title: 'Novo simulado', Icon: Plus, active: url.startsWith('/simulados') },
            { href: '/historico', title: 'Histórico', Icon: History, active: url.startsWith('/historico') },
        ] },
    ];
    const initials = user.name.trim().split(/\s+/).slice(0, 2).map((word) => word[0]).join('').toUpperCase();
    return <div className="shell">
        <Head title={title} />
        <a href="#conteudo" className="skip-link">Pular para o conteúdo</a>
        <aside className="sidebar">
            <Link className="sidebar-brand" href={inAdmin ? '/admin' : '/inicio'} aria-label="PrepAI, início"><Brand /></Link>
            <nav aria-label="Navegação principal">
                {groups.map((group) => <div key={group.label} className="nav-group">
                    <p className="nav-label">{group.label}</p>
                    {group.links.map(({ href, title: label, Icon, active }) => <Link key={href} href={href} className={`nav-item ${active ? 'nav-active' : ''}`} aria-current={active ? 'page' : undefined}><Icon size={19} /> <span>{label}</span></Link>)}
                </div>)}
            </nav>
            <div className="sidebar-profile">
                <div className="avatar" aria-hidden="true">{initials}</div>
                <div className="profile-copy"><strong>{user.name}</strong><small>{admin ? 'Administração' : 'Candidato'}</small></div>
                <Link className="icon-button" href="/logout" as="button" method="post" title="Sair" aria-label="Sair"><LogOut size={17} /></Link>
            </div>
        </aside>
        <div className="main-area">
            <header className="topbar">
                <div className="breadcrumbs"><span>{inAdmin ? 'Administração' : 'Área do candidato'}</span><span aria-hidden="true">/</span><strong>{title}</strong></div>
            </header>
            <main id="conteudo" className="content" tabIndex={-1}>
                {flashNotice && <NoticeBox type="success">{flashNotice}</NoticeBox>}
                {children}
            </main>
            <footer className="footer">PrepAI <span aria-hidden="true">·</span> Preparação para concursos jurídicos</footer>
        </div>
    </div>;
}

export function Heading({ title, description, action }: { title: string; description?: string; action?: ReactNode }) {
    return <div className="page-heading"><div><h1>{title}</h1>{description && <p>{description}</p>}</div>{action}</div>;
}

export function Action({ href, children, secondary = false, ...props }: ButtonHTMLAttributes<HTMLButtonElement> & { href?: string; secondary?: boolean; children: ReactNode }) {
    const className = `button ${secondary ? 'button-secondary' : 'button-primary'} ${props.className ?? ''}`;
    return href
        ? <Link href={href} className={className}>{children}</Link>
        : <button {...props} type={props.type ?? 'button'} className={className}>{children}</button>;
}

export function NoticeBox({ type = 'info', children }: { type?: 'info' | 'error' | 'success'; children: ReactNode }) {
    const Icon = type === 'success' ? CheckCircle2 : CircleAlert;
    return <div className={`notice-box notice-${type}`} role={type === 'error' ? 'alert' : 'status'}><Icon size={19} /><div>{children}</div></div>;
}

export function Field({ label, id, error, hint, children }: { label: string; id: string; error?: string; hint?: string; children: ReactNode }) {
    return <div className="field">
        <label htmlFor={id}>{label}</label>
        {children}
        {hint && <small id={`${id}-hint`}>{hint}</small>}
        {error && <small id={`${id}-error`} className="field-error" role="alert">{error}</small>}
    </div>;
}

export function Input({ error, hint, label, id, ...props }: InputHTMLAttributes<HTMLInputElement> & { label: string; id: string; error?: string; hint?: string }) {
    return <Field id={id} label={label} error={error} hint={hint}>
        <input id={id} {...props} aria-invalid={Boolean(error)} aria-describedby={error ? `${id}-error` : hint ? `${id}-hint` : undefined} />
    </Field>;
}

export function PasswordInput({ error, hint, label, id, children, ...props }: Omit<InputHTMLAttributes<HTMLInputElement>, 'type'> & { label: string; id: string; error?: string; hint?: string; children?: ReactNode }) {
    const [visible, setVisible] = useState(false);
    const describedBy = [error && `${id}-error`, hint && `${id}-hint`, children && `${id}-rules`].filter(Boolean).join(' ') || undefined;
    return <Field id={id} label={label} error={error} hint={hint}>
        <div className="password-control">
            <input id={id} {...props} type={visible ? 'text' : 'password'} aria-invalid={Boolean(error)} aria-describedby={describedBy} />
            <button type="button" className="password-toggle" onClick={() => setVisible((value) => !value)} aria-label={visible ? 'Ocultar senha' : 'Mostrar senha'} aria-pressed={visible} aria-controls={id} title={visible ? 'Ocultar senha' : 'Mostrar senha'}>
                {visible ? <EyeOff size={18} aria-hidden="true" /> : <Eye size={18} aria-hidden="true" />}
            </button>
        </div>
        {children && <div id={`${id}-rules`}>{children}</div>}
    </Field>;
}

export const passwordRules = [
    { label: 'Pelo menos 8 caracteres', test: (value: string) => value.length >= 8 },
    { label: 'Uma letra maiúscula', test: (value: string) => /\p{Lu}/u.test(value) },
    { label: 'Uma letra minúscula', test: (value: string) => /\p{Ll}/u.test(value) },
    { label: 'Um número', test: (value: string) => /\p{N}/u.test(value) },
    { label: 'Um caractere especial', test: (value: string) => /[\p{Z}\p{S}\p{P}]/u.test(value) },
];

export const passwordIsStrong = (value: string) => passwordRules.every((rule) => rule.test(value));

export function PasswordChecklist({ value }: { value: string }) {
    return <ul className="password-rules" aria-label="Requisitos da senha">
        {passwordRules.map((rule) => {
            const ok = rule.test(value);
            return <li key={rule.label} className={ok ? 'rule-ok' : undefined}>
                {ok ? <Check size={14} aria-hidden="true" /> : <span className="rule-dot" aria-hidden="true" />}
                {rule.label}<span className="sr-only">{ok ? ' (atendido)' : ' (pendente)'}</span>
            </li>;
        })}
    </ul>;
}

export function Empty({ Icon = ClipboardList, title, text, action }: { Icon?: LucideIcon; title: string; text: string; action?: ReactNode }) {
    return <div className="empty"><div className="tile-icon"><Icon size={22} /></div><h3>{title}</h3><p>{text}</p>{action}</div>;
}

export function Stat({ Icon, label, value, tone = 'brand' }: { Icon: LucideIcon; label: string; value: ReactNode; tone?: string }) {
    return <div className="card stat"><div className={`tile-icon tone-${tone}`}><Icon size={21} /></div><div><p>{label}</p><strong>{value}</strong></div></div>;
}

export function HistoryList({ rows }: { rows: HistoryRow[] }) {
    return <ul className="history-list">
        {rows.map((row) => <li key={row.id}>
            <Link className="history-row" href={`/simulados/${row.id}/resultado`}>
                <span className="tile-icon"><ClipboardList size={19} /></span>
                <span className="history-title"><strong>{row.notice}</strong><small>{date.format(new Date(row.date))} · {row.total} questões</small></span>
                <span className={`pill ${row.percent === null ? 'pill-neutral' : 'pill-green'}`}>{row.percent === null ? 'Indisponível' : `${number.format(row.percent)}% de acertos`}</span>
                <ArrowUpRight size={17} className="row-arrow" aria-hidden="true" />
            </Link>
        </li>)}
    </ul>;
}
