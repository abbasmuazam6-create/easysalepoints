// frontend/src/utils/pdfGenerator.ts

import jsPDF from 'jspdf';
import autoTable from 'jspdf-autotable';
import dayjs from 'dayjs';

// ============================================================
// INTERFACES
// ============================================================
export interface InvoiceData {
    shop: {
        name: string;
        address: string;
        phone: string;
        email: string;
        tax_number?: string;
        logo?: string;
    };
    sale: {
        invoice_number: string;
        date: string;
        customer: {
            name: string;
            phone: string;
            address: string;
            email: string;
        };
        items: Array<{
            name: string;
            quantity: number;
            quantity_1?: number;
            quantity_2?: number;
            unit_1?: string;
            unit_2?: string;
            selected_unit?: string;
            unit_price: number;
            total: number;
            line_total?: number;
            product?: any;
            category?: string;
        }>;
        subtotal: number;
        discount_type: string;
        discount_value: number;
        expense_total: number;
        grand_total: number;
        amount_paid: number;
        balance: number;
        payment_method: string;
        notes: string;
        shop_type?: string;
    };
    type: 'thermal' | 'a4';
}

export interface LedgerData {
    shop: {
        name: string;
        address: string;
        phone: string;
        email: string;
        tax_number?: string;
        logo?: string;
    };
    customer: {
        id: number;
        name: string;
        phone: string;
        address: string;
        email: string;
    };
    transactions: Array<{
        date: string;
        invoice_number: string;
        description: string;
        debit: number;
        credit: number;
        balance: number;
    }>;
    summary: {
        totalSales: number;
        totalPaid: number;
        balance: number;
        transactionCount: number;
        totalDebit: number;
        totalCredit: number;
    };
}

export interface SupplierLedgerData {
    shop: {
        name: string;
        address: string;
        phone: string;
        email: string;
        tax_number?: string;
        logo?: string;
    };
    supplier: {
        id: number;
        name: string;
        phone: string;
        address: string;
        email: string;
    };
    transactions: Array<{
        date: string;
        reference?: string;
        invoice_number?: string;
        description: string;
        debit: number;
        credit: number;
        balance: number;
    }>;
    summary: {
        totalPurchases?: number;
        totalPaid?: number;
        balance: number;
        transactionCount: number;
        totalDebit?: number;
        totalCredit?: number;
    };
}

// ============================================================
// HELPER FUNCTIONS
// ============================================================
async function imageToBase64(url: string): Promise<string | null> {
    if (!url) return null;
    if (url.startsWith('data:image/')) return url;

    try {
        let fullUrl = url;
        if (url.startsWith('/storage/')) {
            fullUrl = `${window.location.origin}${url}`;
        } else if (!url.startsWith('http')) {
            fullUrl = `${window.location.origin}/storage/${url}`;
        }
        
        const response = await fetch(fullUrl, { mode: 'cors' });
        if (!response.ok) return null;
        
        const blob = await response.blob();
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onloadend = () => resolve(reader.result as string);
            reader.onerror = () => resolve(null);
            reader.readAsDataURL(blob);
        });
    } catch (error) {
        console.warn('Failed to load image base64:', error);
        return null;
    }
}

function formatPrice(price: any): string {
    const num = Number(price);
    if (isNaN(num) || num === 0) return '0';
    return Math.round(num).toLocaleString();
}

function ensureSpace(doc: jsPDF, currentY: number, requiredSpace: number, margin: number): number {
    const pageHeight = doc.internal.pageSize.getHeight();
    if (currentY + requiredSpace > pageHeight - margin) {
        doc.addPage();
        return margin + 10;
    }
    return currentY;
}

// ============================================================
// SUPPLIER LEDGER PDF
// ============================================================
export async function generateSupplierLedgerPDF(data: SupplierLedgerData): Promise<jsPDF> {
    const { shop, supplier, transactions, summary } = data;

    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4',
        hotfixes: ['px_scaling'],
    });

    const pageWidth = 210;
    const margin = 15;
    let y = margin;

    let logoBase64: string | null = null;
    if (shop?.logo) {
        logoBase64 = await imageToBase64(shop.logo);
    }

    if (logoBase64) {
        try {
            doc.addImage(logoBase64, 'PNG', margin, margin, 35, 25);
        } catch (e) {
            console.warn('Logo render issue:', e);
        }
    }

    const nameX = logoBase64 ? margin + 42 : margin;
    doc.setFontSize(16);
    doc.setFont('helvetica', 'bold');
    doc.text(shop?.name || 'Store Name', nameX, margin + 12);

    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    let yPos = margin + 18;
    if (shop?.address) {
        doc.text(shop.address, nameX, yPos);
        yPos += 4;
    }
    doc.text(`Phone: ${shop?.phone || ''}`, nameX, yPos);

    doc.setFontSize(22);
    doc.setFont('helvetica', 'bold');
    doc.text('SUPPLIER LEDGER', pageWidth - margin, margin + 12, { align: 'right' });
    doc.setFontSize(12);
    doc.text(`#${supplier?.id || ''}`, pageWidth - margin, margin + 22, { align: 'right' });

    y = Math.max(yPos, margin + 30);
    doc.setDrawColor(0);
    doc.line(margin, y, pageWidth - margin, y);
    y += 8;

    doc.setFontSize(11);
    doc.setFont('helvetica', 'bold');
    doc.text('Supplier Details:', margin, y);
    y += 5;

    doc.setFont('helvetica', 'normal');
    doc.text(supplier?.name || 'Unknown Supplier', margin, y);
    y += 4;
    if (supplier?.phone) {
        doc.text(`Phone: ${supplier.phone}`, margin, y);
        y += 4;
    }
    if (supplier?.address) {
        doc.text(`Address: ${supplier.address}`, margin, y);
        y += 4;
    }

    y += 4;
    doc.line(margin, y, pageWidth - margin, y);
    y += 8;

    const cardWidth = (pageWidth - margin * 2 - 12) / 4;
    const cardX = [margin, margin + cardWidth + 4, margin + (cardWidth + 4) * 2, margin + (cardWidth + 4) * 3];

    const totalPurchases = summary.totalPurchases ?? summary.totalDebit ?? 0;
    const totalPaid = summary.totalPaid ?? summary.totalCredit ?? 0;

    const cards = [
        { label: 'Total Purchases', value: `Rs ${formatPrice(totalPurchases)}` },
        { label: 'Total Paid', value: `Rs ${formatPrice(totalPaid)}` },
        { label: 'Balance', value: `Rs ${formatPrice(summary.balance)}`, highlight: summary.balance > 0 },
        { label: 'Transactions', value: summary.transactionCount.toString() },
    ];

    cards.forEach((card, index) => {
        const x = cardX[index];
        doc.setDrawColor(0);
        doc.setFillColor(248, 249, 250);
        doc.rect(x, y, cardWidth, 20, 'FD');
        doc.setFontSize(8);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(100, 100, 100);
        doc.text(card.label, x + 4, y + 6);
        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(card.highlight ? 200 : 0, 0, 0);
        doc.text(card.value, x + 4, y + 15);
    });

    y += 26;

    const tableColumns = [
        { header: '#', dataKey: 'index' },
        { header: 'Date', dataKey: 'date' },
        { header: 'Reference', dataKey: 'reference' },
        { header: 'Description', dataKey: 'description' },
        { header: 'Debit', dataKey: 'debit' },
        { header: 'Credit', dataKey: 'credit' },
        { header: 'Balance', dataKey: 'balance' },
    ];

    const tableRows = (transactions || []).map((item, index) => ({
        index: index + 1,
        date: item.date ? dayjs(item.date).format('DD MMM YYYY') : '-',
        reference: item.reference || item.invoice_number || '-',
        description: item.description || '-',
        debit: item.debit > 0 ? `Rs ${formatPrice(item.debit)}` : '-',
        credit: item.credit > 0 ? `Rs ${formatPrice(item.credit)}` : '-',
        balance: `Rs ${formatPrice(item.balance)}`,
    }));

    autoTable(doc, {
        startY: y,
        head: [tableColumns.map(c => c.header)],
        body: tableRows.map(row => tableColumns.map(c => row[c.dataKey as keyof typeof row])),
        styles: {
            fontSize: 9,
            cellPadding: 3,
            lineColor: [220, 220, 220],
            lineWidth: 0.1,
            textColor: [0, 0, 0],
            overflow: 'linebreak'
        },
        headStyles: {
            fillColor: [26, 26, 46],
            textColor: [255, 255, 255],
            fontStyle: 'bold',
            fontSize: 9,
        },
        columnStyles: {
            0: { cellWidth: 12, halign: 'center' },
            1: { cellWidth: 28, halign: 'center' },
            2: { cellWidth: 28, halign: 'center' },
            3: { cellWidth: 'auto' },
            4: { cellWidth: 25, halign: 'right' },
            5: { cellWidth: 25, halign: 'right' },
            6: { cellWidth: 25, halign: 'right' },
        },
        margin: { top: margin, left: margin, right: margin, bottom: margin },
        pageBreak: 'auto',
        rowPageBreak: 'auto',
    });

    return doc;
}

// ============================================================
// INVOICE PDF
// ============================================================
export async function generateInvoicePDF(data: InvoiceData): Promise<jsPDF> {
    const { shop, sale, type } = data;
    const isThermal = type === 'thermal';

    const subtotal = Number(sale.subtotal) || 0;
    const discount = Number(sale.discount_value) || 0;
    const expenseTotal = Number(sale.expense_total) || 0;
    const grandTotal = subtotal - discount + expenseTotal;
    const amountPaid = Number(sale.amount_paid) || 0;
    const balance = grandTotal - amountPaid;

    if (isThermal) {
        const estimatedHeight = Math.max(180, 100 + sale.items.length * 10);
        const doc = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: [80, estimatedHeight],
            hotfixes: ['px_scaling'],
        });

        const pageWidth = 80;
        const margin = 5;
        let y = margin + 5;

        doc.setFontSize(14);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(0, 0, 0);
        doc.text(shop.name, pageWidth / 2, y, { align: 'center' });
        y += 6;

        doc.setFontSize(9);
        doc.setFont('helvetica', 'normal');
        doc.setTextColor(40, 40, 40);
        if (shop.address) {
            doc.text(shop.address, pageWidth / 2, y, { align: 'center' });
            y += 4;
        }
        doc.text(`Phone: ${shop.phone}`, pageWidth / 2, y, { align: 'center' });
        y += 4;
        if (shop.tax_number) {
            doc.text(`Tax: ${shop.tax_number}`, pageWidth / 2, y, { align: 'center' });
            y += 4;
        }

        doc.setDrawColor(0, 0, 0);
        doc.setLineWidth(0.5);
        doc.line(margin, y, pageWidth - margin, y);
        y += 5;

        doc.setFontSize(9);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(0, 0, 0);
        doc.text(`INVOICE: #${sale.invoice_number}`, margin, y);
        y += 5;

        doc.setFont('helvetica', 'normal');
        doc.setTextColor(40, 40, 40);
        doc.text(`Date: ${dayjs(sale.date).format('DD MMM YYYY, h:mm A')}`, margin, y);
        y += 4;
        doc.text(`Customer: ${sale.customer?.name || 'Walk-in'}`, margin, y);
        y += 4;
        if (sale.customer?.phone) {
            doc.text(`Phone: ${sale.customer.phone}`, margin, y);
            y += 4;
        }
        doc.text(`Payment: ${sale.payment_method}`, margin, y);
        y += 5;

        doc.setDrawColor(0, 0, 0);
        doc.setLineWidth(0.3);
        doc.line(margin, y, pageWidth - margin, y);
        y += 5;

        const colItemX = margin;
        const colQtyX = pageWidth - margin - 38;
        const colPriceX = pageWidth - margin - 22;
        const colTotalX = pageWidth - margin;

        doc.setFont('helvetica', 'bold');
        doc.text('Item', colItemX, y);
        doc.text('Qty', colQtyX, y, { align: 'center' });
        doc.text('Price', colPriceX, y, { align: 'right' });
        doc.text('Total', colTotalX, y, { align: 'right' });
        y += 4;

        doc.line(margin, y, pageWidth - margin, y);
        y += 4;

        doc.setFont('helvetica', 'normal');

        sale.items.forEach((item) => {
            const name = item.product?.name || item.name || 'Item';
            const qty = item.quantity || 1;
            const price = formatPrice(item.unit_price);
            const total = formatPrice(item.total || item.line_total || 0);

            const lines = doc.splitTextToSize(name, 30);
            lines.forEach((line: string, i: number) => {
                if (i === 0) {
                    doc.text(line, colItemX, y);
                    doc.text(String(qty), colQtyX, y, { align: 'center' });
                    doc.text(price, colPriceX, y, { align: 'right' });
                    doc.text(total, colTotalX, y, { align: 'right' });
                } else {
                    doc.text(line, colItemX + 2, y);
                }
                y += 4;
            });
        });

        y += 2;
        doc.line(margin, y, pageWidth - margin, y);
        y += 5;

        const labelX = margin + 25;
        const valueX = pageWidth - margin;

        doc.text('Subtotal:', labelX, y);
        doc.text(`Rs ${formatPrice(subtotal)}`, valueX, y, { align: 'right' });
        y += 4;

        if (discount > 0) {
            doc.text('Discount:', labelX, y);
            doc.text(`- Rs ${formatPrice(discount)}`, valueX, y, { align: 'right' });
            y += 4;
        }

        doc.setFont('helvetica', 'bold');
        doc.text('GRAND TOTAL:', labelX - 5, y);
        doc.text(`Rs ${formatPrice(grandTotal)}`, valueX, y, { align: 'right' });
        y += 5;

        doc.setFont('helvetica', 'normal');
        doc.text('Paid:', labelX, y);
        doc.text(`Rs ${formatPrice(amountPaid)}`, valueX, y, { align: 'right' });
        y += 4;

        if (balance > 0) {
            doc.setFont('helvetica', 'bold');
            doc.text('Balance:', labelX, y);
            doc.text(`Rs ${formatPrice(balance)}`, valueX, y, { align: 'right' });
            y += 4;
        }

        y += 4;
        doc.text('Thank you for your business!', pageWidth / 2, y, { align: 'center' });

        return doc;
    } else {
        const doc = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            hotfixes: ['px_scaling'],
        });

        const pageWidth = 210;
        const margin = 15;
        let y = margin;

        let logoBase64: string | null = null;
        if (shop.logo) {
            logoBase64 = await imageToBase64(shop.logo);
        }

        if (logoBase64) {
            try {
                doc.addImage(logoBase64, 'PNG', margin, margin, 35, 25);
            } catch (e) {
                console.warn('Logo render failed:', e);
            }
        }

        const nameX = logoBase64 ? margin + 42 : margin;
        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text(shop.name, nameX, margin + 12);
        
        doc.setFontSize(10);
        doc.setFont('helvetica', 'normal');
        let yPos = margin + 18;
        if (shop.address) {
            doc.text(shop.address, nameX, yPos);
            yPos += 4;
        }
        doc.text(`Phone: ${shop.phone}`, nameX, yPos);

        doc.setFontSize(24);
        doc.setFont('helvetica', 'bold');
        doc.text('INVOICE', pageWidth - margin, margin + 12, { align: 'right' });
        doc.setFontSize(12);
        doc.text(`#${sale.invoice_number}`, pageWidth - margin, margin + 22, { align: 'right' });

        y = Math.max(yPos, margin + 32);
        doc.line(margin, y, pageWidth - margin, y);
        y += 8;

        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.text('Bill To:', margin, y);
        y += 5;

        doc.setFont('helvetica', 'normal');
        doc.text(sale.customer?.name || 'Walk-in Customer', margin, y);
        y += 4;
        if (sale.customer?.phone) {
            doc.text(`Phone: ${sale.customer.phone}`, margin, y);
            y += 4;
        }

        y += 4;
        doc.line(margin, y, pageWidth - margin, y);
        y += 8;

        const tableColumns = [
            { header: '#', dataKey: 'index' },
            { header: 'Description', dataKey: 'name' },
            { header: 'Qty', dataKey: 'quantity' },
            { header: 'Unit Price', dataKey: 'unit_price' },
            { header: 'Total', dataKey: 'total' },
        ];

        const tableRows = sale.items.map((item, index) => ({
            index: index + 1,
            name: item.product?.name || item.name || 'Item',
            quantity: item.quantity || 1,
            unit_price: `Rs ${formatPrice(item.unit_price)}`,
            total: `Rs ${formatPrice(item.total || item.line_total || 0)}`,
        }));

        autoTable(doc, {
            startY: y,
            head: [tableColumns.map(c => c.header)],
            body: tableRows.map(row => tableColumns.map(c => row[c.dataKey as keyof typeof row])),
            styles: { fontSize: 9, cellPadding: 3, overflow: 'linebreak' },
            headStyles: { fillColor: [26, 26, 46], textColor: [255, 255, 255] },
            margin: { top: margin, left: margin, right: margin, bottom: margin },
            pageBreak: 'auto',
            rowPageBreak: 'auto',
        });

        const finalY = (doc as any).lastAutoTable.finalY + 8;
        y = ensureSpace(doc, finalY, 50, margin);

        const labelX = margin + 100;
        const valueX = pageWidth - margin;

        doc.setFontSize(10);
        doc.setFont('helvetica', 'normal');
        doc.text('Subtotal', labelX, y);
        doc.text(`Rs ${formatPrice(subtotal)}`, valueX, y, { align: 'right' });
        y += 5;

        if (discount > 0) {
            doc.text('Discount', labelX, y);
            doc.text(`- Rs ${formatPrice(discount)}`, valueX, y, { align: 'right' });
            y += 5;
        }

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(12);
        doc.text('GRAND TOTAL', labelX, y);
        doc.text(`Rs ${formatPrice(grandTotal)}`, valueX, y, { align: 'right' });
        y += 6;

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(10);
        doc.text('Amount Paid', labelX, y);
        doc.text(`Rs ${formatPrice(amountPaid)}`, valueX, y, { align: 'right' });

        return doc;
    }
}

// ============================================================
// CUSTOMER LEDGER PDF
// ============================================================
export async function generateLedgerPDF(data: LedgerData): Promise<jsPDF> {
    const { shop, customer, transactions, summary } = data;

    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4',
        hotfixes: ['px_scaling'],
    });

    const pageWidth = 210;
    const margin = 15;
    let y = margin;

    let logoBase64: string | null = null;
    if (shop.logo) {
        logoBase64 = await imageToBase64(shop.logo);
    }

    if (logoBase64) {
        try {
            doc.addImage(logoBase64, 'PNG', margin, margin, 35, 25);
        } catch (e) {
            console.warn('Logo render issue:', e);
        }
    }

    const nameX = logoBase64 ? margin + 42 : margin;
    doc.setFontSize(16);
    doc.setFont('helvetica', 'bold');
    doc.text(shop.name, nameX, margin + 12);

    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    let yPos = margin + 18;
    if (shop.address) {
        doc.text(shop.address, nameX, yPos);
        yPos += 4;
    }
    doc.text(`Phone: ${shop.phone}`, nameX, yPos);

    doc.setFontSize(24);
    doc.setFont('helvetica', 'bold');
    doc.text('CUSTOMER LEDGER', pageWidth - margin, margin + 12, { align: 'right' });
    doc.setFontSize(14);
    doc.text(`#${customer.id}`, pageWidth - margin, margin + 24, { align: 'right' });

    y = Math.max(yPos, margin + 32);
    doc.setDrawColor(0);
    doc.line(margin, y, pageWidth - margin, y);
    y += 8;

    doc.setFontSize(11);
    doc.setFont('helvetica', 'bold');
    doc.text('Customer:', margin, y);
    y += 5;

    doc.setFont('helvetica', 'normal');
    doc.text(customer.name || 'Unknown Customer', margin, y);
    y += 4;
    if (customer.phone) {
        doc.text(`Phone: ${customer.phone}`, margin, y);
        y += 4;
    }

    y += 4;
    doc.line(margin, y, pageWidth - margin, y);
    y += 8;

    const cardWidth = (pageWidth - margin * 2 - 12) / 4;
    const cardX = [margin, margin + cardWidth + 4, margin + (cardWidth + 4) * 2, margin + (cardWidth + 4) * 3];

    const cards = [
        { label: 'Total Sales', value: `Rs ${formatPrice(summary.totalSales)}` },
        { label: 'Total Paid', value: `Rs ${formatPrice(summary.totalPaid)}` },
        { label: 'Balance', value: `Rs ${formatPrice(summary.balance)}`, highlight: summary.balance > 0 },
        { label: 'Transactions', value: summary.transactionCount.toString() },
    ];

    cards.forEach((card, index) => {
        const x = cardX[index];
        doc.setDrawColor(0);
        doc.setFillColor(248, 249, 250);
        doc.rect(x, y, cardWidth, 20, 'FD');
        doc.setFontSize(8);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(100, 100, 100);
        doc.text(card.label, x + 4, y + 6);
        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(card.highlight ? 200 : 0, 0, 0);
        doc.text(card.value, x + 4, y + 15);
    });

    y += 24;

    const tableColumns = [
        { header: '#', dataKey: 'index' },
        { header: 'Date', dataKey: 'date' },
        { header: 'Invoice #', dataKey: 'invoice_number' },
        { header: 'Description', dataKey: 'description' },
        { header: 'Debit', dataKey: 'debit' },
        { header: 'Credit', dataKey: 'credit' },
        { header: 'Balance', dataKey: 'balance' },
    ];

    const tableRows = transactions.map((item, index) => ({
        index: index + 1,
        date: dayjs(item.date).format('DD MMM YYYY'),
        invoice_number: item.invoice_number || '-',
        description: item.description || '-',
        debit: item.debit > 0 ? `Rs ${formatPrice(item.debit)}` : '-',
        credit: item.credit > 0 ? `Rs ${formatPrice(item.credit)}` : '-',
        balance: `Rs ${formatPrice(item.balance)}`,
    }));

    autoTable(doc, {
        startY: y,
        head: [tableColumns.map(c => c.header)],
        body: tableRows.map(row => tableColumns.map(c => row[c.dataKey as keyof typeof row])),
        styles: { fontSize: 9, cellPadding: 3, textColor: [0, 0, 0], overflow: 'linebreak' },
        headStyles: { fillColor: [26, 26, 46], textColor: [255, 255, 255] },
        margin: { top: margin, left: margin, right: margin, bottom: margin },
        pageBreak: 'auto',
        rowPageBreak: 'auto',
    });

    return doc;
}

// ============================================================
// EXPORTS
// ============================================================
export function downloadPDF(doc: jsPDF, filename: string) {
    doc.save(filename);
}

export function printPDF(doc: jsPDF) {
    // 1. Trigger auto-print instruction inside the PDF structure
    doc.autoPrint();

    // 2. Create blob URL
    const blob = doc.output('blob');
    const blobUrl = URL.createObjectURL(blob);

    // 3. Create hidden iframe for print container
    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    iframe.src = blobUrl;

    document.body.appendChild(iframe);

    // 4. Print after PDF completely loads in DOM context
    iframe.onload = () => {
        setTimeout(() => {
            if (iframe.contentWindow) {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            }
            // Cleanup blob and iframe after print dialog resolves
            setTimeout(() => {
                document.body.removeChild(iframe);
                URL.revokeObjectURL(blobUrl);
            }, 2000);
        }, 500);
    };
}