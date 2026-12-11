import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { InvoiceDocumentCard } from '@/components/invoicing/invoice-document-card';
import invoicesRoutes from '@/routes/invoices';
import type { InvoiceShowProps } from '@/types/invoicing';

export default function InvoiceShow() {
    const { invoice } = usePage<InvoiceShowProps>().props;

    return (
        <>
            <Head title={invoice.invoice_number} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex items-center gap-3">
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
                </div>

                <InvoiceDocumentCard invoice={invoice} />
            </div>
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
