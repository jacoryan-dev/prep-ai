import { Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '../../components/auth';
import { Action, Input, NoticeBox, PasswordInput } from '../../components/ui';

export default function Login({ status }: { status?: string }) {
    const form = useForm({ email: '', password: '', remember: false });
    return <AuthLayout title="Entrar na PrepAI" description="Acesse sua conta para continuar seus estudos.">
        {status && <NoticeBox type="success">{status}</NoticeBox>}
        <form className="form-stack" onSubmit={(event) => { event.preventDefault(); form.post('/login', { onError: () => form.reset('password') }); }}>
            <Input id="email" label="E-mail" type="email" placeholder="seu@email.com" autoComplete="username" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <PasswordInput id="password" label="Senha" placeholder="Sua senha" autoComplete="current-password" required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
            <div className="auth-options"><label className="check-label"><input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} /> Manter conectado</label><Link className="text-link" href="/forgot-password">Esqueci a senha</Link></div>
            <Action type="submit" disabled={form.processing}>{form.processing ? 'Entrando…' : 'Entrar'}</Action>
        </form>
        <p className="auth-footer">Ainda não tem conta? <Link className="text-link" href="/register">Criar conta</Link></p>
    </AuthLayout>;
}
