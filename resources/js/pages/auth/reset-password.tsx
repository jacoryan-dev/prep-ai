import { Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '../../components/auth';
import { Action, Input, NoticeBox } from '../../components/ui';

export default function Reset({ email, token }: { email: string; token: string }) {
    const form = useForm({ email, token, password: '', password_confirmation: '' });
    return <AuthLayout title="Redefinir senha" description="Escolha uma nova senha para a sua conta.">
        <form className="form-stack" onSubmit={(e) => { e.preventDefault(); form.post('/reset-password'); }}>
            {form.errors.token && <NoticeBox type="error">{form.errors.token}</NoticeBox>}
            <Input id="email" label="E-mail" type="email" autoComplete="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <Input id="password" label="Nova senha" type="password" autoComplete="new-password" minLength={8} required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
            <Input id="password_confirmation" label="Confirmar senha" type="password" autoComplete="new-password" required value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} />
            <Action type="submit" disabled={form.processing}>{form.processing ? 'Salvando…' : 'Salvar nova senha'}</Action>
        </form>
        <p className="auth-footer"><Link className="text-link" href="/forgot-password">Solicitar outro link</Link></p>
    </AuthLayout>;
}
