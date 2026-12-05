import { Form, Head } from '@inertiajs/react';
import { Disc3 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { join } from '@/routes/room';

export default function Join({
    venue,
}: {
    venue: { name: string; slug: string };
}) {
    return (
        <>
            <Head title={`Join ${venue.name}`} />
            <main className="flex min-h-svh flex-col items-center justify-center bg-background p-6">
                <div className="w-full max-w-sm space-y-6">
                    <div className="space-y-2 text-center">
                        <Disc3 className="mx-auto size-10 text-primary" />
                        <h1 className="text-2xl font-semibold">{venue.name}</h1>
                        <p className="text-sm text-muted-foreground">
                            Request songs and vote on what plays next.
                        </p>
                    </div>

                    <Form {...join.form(venue.slug)} className="space-y-4">
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="display_name">
                                        What should we call you?
                                    </Label>
                                    <Input
                                        id="display_name"
                                        name="display_name"
                                        required
                                        maxLength={40}
                                        autoFocus
                                        autoComplete="nickname"
                                        placeholder="First name or nickname"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Shown next to your requests on the TV.
                                    </p>
                                    <InputError message={errors.display_name} />
                                </div>
                                <Button
                                    className="w-full"
                                    disabled={processing}
                                >
                                    Join the jukebox
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            </main>
        </>
    );
}
