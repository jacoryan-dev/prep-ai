import { Link, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { AuthLayout } from '../../components/auth';
import { Action, Input, NoticeBox, PasswordChecklist, PasswordInput, passwordIsStrong } from '../../components/ui';

export default function Reset({ email, token }: { email: string; token: string }) {
    const form = useForm({ email, token, password: '', password_confirmation: '' });
    const [checked, setChecked] = useState(false);
    const mismatch = form.data.password_confirmation !== '' && form.data.password !== form.data.password_confirmation;
    const passwordError = form.errors.password ?? (checked && !passwordIsStrong(form.data.password) ? 'A senha ainda não atende a todos os requisitos.' : undefined);
    const confirmationError = form.errors.password_confirmation ?? ((checked || mismatch) && form.data.password !== form.data.password_confirmation ? 'As senhas não conferem. Digite a mesma senha nos dois campos.' : undefined);
    const submit = (event: FormEvent) => {
        event.preventDefault();
        setChecked(true);
        if (!passwordIsStrong(form.data.password) || form.data.password !== form.data.password_confirmation) return;
        form.post('/reset-password', { onError: () => form.reset('password', 'password_confirmation') });
    };
    return <AuthLayout title="Redefinir senha" description="Escolha uma nova senha para a sua conta.">
        <form className="form-stack" onSubmit={submit} noValidate>
            {form.errors.token && <NoticeBox type="error">{form.errors.token}</NoticeBox>}
            <Input id="email" label="E-mail" type="email" autoComplete="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <PasswordInput id="password" label="Nova senha" autoComplete="new-password" required value={form.data.password} onChange={(e) => { form.setData('password', e.target.value); form.clearErrors('password'); }} error={passwordError}>
                <PasswordChecklist value={form.data.password} />
            </PasswordInput>
            <PasswordInput id="password_confirmation" label="Confirmar senha" autoComplete="new-password" required value={form.data.password_confirmation} onChange={(e) => { form.setData('password_confirmation', e.target.value); form.clearErrors('password_confirmation'); }} error={confirmationError} />
            <Action type="submit" disabled={form.processing}>{form.processing ? 'Salvando…' : 'Salvar nova senha'}</Action>
        </form>
        <p className="auth-footer"><Link className="text-link" href="/forgot-password">Solicitar outro link</Link></p>
    </AuthLayout>;
}
