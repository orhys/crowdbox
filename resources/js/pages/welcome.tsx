import { Head, Link, usePage } from '@inertiajs/react';
import { Disc3 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { login, register } from '@/routes';
import { show as host } from '@/routes/host';

export default function Welcome({
    canRegister = true,
}: {
    canRegister?: boolean;
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Crowdbox" />
            <main className="flex min-h-svh flex-col items-center justify-center gap-8 bg-background p-6 text-center">
                <Disc3 className="size-14 text-primary" />
                <div className="max-w-md space-y-3">
                    <h1 className="text-3xl font-semibold">Crowdbox</h1>
                    <p className="text-muted-foreground">
                        A jukebox the whole room controls. Guests scan a code,
                        request songs and vote, and when the queue runs dry the
                        music follows the taste of the people actually there.
                    </p>
                </div>
                <div className="flex gap-3">
                    {auth.user ? (
                        <Button asChild>
                            <Link href={host()}>Open the jukebox</Link>
                        </Button>
                    ) : (
                        <>
                            <Button asChild>
                                <Link href={login()}>Host log in</Link>
                            </Button>
                            {canRegister && (
                                <Button asChild variant="outline">
                                    <Link href={register()}>
                                        Create host account
                                    </Link>
                                </Button>
                            )}
                        </>
                    )}
                </div>
                <p className="text-xs text-muted-foreground">
                    Guests: scan the QR code at your table to join.
                </p>
            </main>
        </>
    );
}
