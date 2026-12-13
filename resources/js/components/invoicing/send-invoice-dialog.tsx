import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useSendInvoiceEmail } from '@/hooks/use-send-invoice-email';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    invoiceId: number;
};

/**
 * Dialog for emailing the invoice PDF to the client (or a custom recipient).
 * An optional personal message is included in the email body.
 */
export function SendInvoiceDialog({ open, onOpenChange, invoiceId }: Props) {
    const { values, errors, processing, setValue, submit } =
        useSendInvoiceEmail({
            invoiceId,
            open,
            onSubmitted: () => onOpenChange(false),
        });

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        submit();
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="sm:max-w-md"
                data-testid="send-invoice-dialog"
            >
                <DialogHeader>
                    <DialogTitle>Send invoice email</DialogTitle>
                    <DialogDescription>
                        Queue the invoice PDF for delivery. Leave the address
                        blank to use the client’s email on file.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="grid gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="send-invoice-email">
                            Recipient email
                        </Label>
                        <Input
                            id="send-invoice-email"
                            type="email"
                            value={values.email}
                            onChange={(event) =>
                                setValue('email', event.target.value)
                            }
                            placeholder="Defaults to the client’s email"
                            maxLength={255}
                            data-testid="send-invoice-email"
                        />
                        {errors.email !== undefined && (
                            <p className="text-xs text-destructive">
                                {errors.email}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="send-invoice-message">
                            Message (optional)
                        </Label>
                        <textarea
                            id="send-invoice-message"
                            rows={4}
                            placeholder="Add a personal note…"
                            className="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                            value={values.message}
                            disabled={processing}
                            data-testid="send-invoice-message"
                            onChange={(event) =>
                                setValue('message', event.target.value)
                            }
                        />
                        {errors.message !== undefined && (
                            <p className="text-xs text-destructive">
                                {errors.message}
                            </p>
                        )}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                            disabled={processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-testid="send-invoice-submit"
                        >
                            {processing ? 'Sending…' : 'Send email'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
