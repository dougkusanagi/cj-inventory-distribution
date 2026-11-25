import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { accept } from '@/routes/store-account';

export default function StoreInvite({
    accountId,
    query,
}: {
    accountId: number;
    query: { token: string; expires: string; signature: string };
}) {
    return (
        <>
            <Head title="Aceitar convite da loja" />
            <Form {...accept.form(accountId, { query })} className="grid gap-4">
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="password">Senha</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                required
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirmar senha
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                required
                            />
                        </div>
                        <Button
                            type="submit"
                            className="h-11"
                            disabled={processing}
                        >
                            {processing
                                ? 'Ativando acesso…'
                                : 'Aceitar convite'}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

StoreInvite.layout = {
    title: 'Convite da sua loja',
    description:
        'Crie uma senha para ativar a conta. Depois você pode adicionar uma chave de acesso.',
};
