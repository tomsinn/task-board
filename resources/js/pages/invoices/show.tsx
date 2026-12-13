import { useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, Download, Send } from 'lucide-react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import { InvoiceDocumentCard } from '@/components/invoicing/invoice-document-card';
import { SendInvoiceDialog } from '@/components/invoicing/send-invoice-dialog';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/hooks/use-permission';
import invoicesRoutes from '@/routes/invoices';
import type { InvoiceShowProps } from '@/types/invoicing';

export default function InvoiceShow() {
    const { invoice } = usePage<InvoiceShowProps>().props;
    const { can } = usePermission();
    const [sendOpen, setSendOpen] = useState(false);

    const handleDownloadPdf = (): void => {
        window.location.href = InvoiceController.downloadPdf.url({
            invoice: invoice.id,
        });
    };

    return (
        <>
            <Head title={invoice.invoice_number} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <Link
                        href={invoicesRoutes.index()}
                        className="text-muted-foreground hover:text-foreground"
                        prefetch
                        aria-label="Back to invoices"
                    >
                        <ArrowLeft className="size-4" />
                    </Link>
                    <div>
                        <h1 className="text-xl font-semibold">
                            {invoice.invoice_number}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Invoice document
                        </p>
                    </div>
                    <div className="ml-auto flex items-center gap-2">
                        <Button
                            variant="outline"
                            onClick={handleDownloadPdf}
                            data-testid="invoice-download-pdf"
                        >
                            <Download className="size-4" />
                            Download PDF
                        </Button>
                        {can('invoices.update') && (
                            <Button
                                onClick={() => setSendOpen(true)}
                                data-testid="invoice-send-email"
                            >
                                <Send className="size-4" />
                                Send email
                            </Button>
                        )}
                    </div>
                </div>

                <InvoiceDocumentCard invoice={invoice} />
            </div>

            <SendInvoiceDialog
                open={sendOpen}
                onOpenChange={setSendOpen}
                invoiceId={invoice.id}
            />
        </>
    );
}

InvoiceShow.layout = {
    breadcrumbs: [
        {
            title: 'Invoices',
            href: invoicesRoutes.index(),
        },
    ],
};
