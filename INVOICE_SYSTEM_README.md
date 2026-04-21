# Invoice/Bill Download System - Installation Guide

## Overview
This Invoice System allows vendors to download professional PDF invoices for their orders from the Kisan Bazaar (Farmers Market) platform.

## Files Created
1. **invoice.php** - Invoice preview page with professional layout
2. **generate_invoice_pdf.php** - PDF generation using TCPDF library
3. **order-success.php** - Updated with "Download Invoice" button

## Installation Steps

### Step 1: Download TCPDF Library (REQUIRED)

The PDF generation requires the TCPDF library. Choose one of these methods:

#### Method A: Direct Download (Easiest for beginners)
1. Go to: https://github.com/tecnickcom/TCPDF/releases
2. Download the latest release ZIP file
3. Extract the ZIP file in your project folder
4. Rename the extracted folder to `tcpdf`
5. Your folder structure should be:
   ```
   farmers_market/
   ├── tcpdf/
   │   ├── tcpdf.php
   │   └── ...
   ├── invoice.php
   ├── generate_invoice_pdf.php
   └── ...
   ```

#### Method B: Using Composer (Recommended for developers)
If you have Composer installed, run this command in your project folder:
```bash
composer require tecnickcom/tcpdf
```

This will create a `vendor` folder with TCPDF installed.

### Step 2: Verify Installation
After installing TCPDF, test the system:
1. Place an order on your website
2. On the order success page, click "Download Invoice" button
3. You should see the invoice preview page
4. Click "Download PDF Invoice" button
5. The PDF should download automatically

## Features

### Security
- ✅ Only logged-in users can access invoices
- ✅ Users can only download their own order invoices
- ✅ Order ID validation prevents unauthorized access

### Invoice Design
- ✅ Professional green-themed layout
- ✅ Kisan Bazaar branding with logo
- ✅ Customer details (name, address, phone, email)
- ✅ Order information (date, payment method, status)
- ✅ Product table with quantities and prices
- ✅ Subtotal, shipping, and total calculations
- ✅ Payment status badges (Paid/Pending/Cancelled)

### PDF Features
- ✅ Automatic download with order number as filename
- ✅ Professional PDF layout matching the preview
- ✅ Print-friendly design
- ✅ Page borders and formatting

## Database Tables (Already Exist)

The system uses your existing database tables:

### orders table
- `id` - Order ID
- `order_number` - Unique order number
- `user_id` - Customer user ID
- `NAME`, `EMAIL`, `PHONE` - Customer details
- `address`, `CITY`, `state`, `ZIP` - Shipping address
- `payment_method` - Payment method used
- `SUBTOTAL`, `shipping`, `total` - Price breakdown
- `status` - Order status (pending/completed/cancelled)
- `created_at` - Order date

### order_items table
- `id` - Item ID
- `order_id` - Reference to orders table
- `product_id` - Reference to products table
- `quantity` - Quantity purchased
- `price` - Unit price
- `subtotal` - Line total

## Usage

### For Customers:
1. Complete an order on the website
2. On the order success page, click "Download Invoice"
3. Review the invoice preview
4. Click "Download PDF Invoice" to save the PDF

### For Vendors (My Orders Page):
Add this button to your `my-orders.php` file for each order:
```php
<a href="invoice.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-success">
    <i class="fas fa-file-invoice"></i> Invoice
</a>
```

## Troubleshooting

### Error: "TCPDF Library Not Found"
**Solution**: The TCPDF library is not installed. Follow Step 1 above to install it.

### Error: "Order not found or access denied"
**Solution**: 
- Make sure you're logged in
- You can only access your own orders
- Check that the order_id parameter is correct

### PDF Not Downloading
**Solution**:
- Check browser download settings
- Ensure TCPDF files are not corrupted
- Check PHP error logs for details

### Invoice Shows Wrong Data
**Solution**:
- Verify database connection in `config/database.php`
- Check that order exists in the database
- Ensure order_items are properly linked

## Customization

### Change Invoice Colors
Edit `generate_invoice_pdf.php` and modify the color arrays:
```php
$primary_color = array(40, 167, 69); // RGB values for green
```

### Add Company Logo
To add an actual image logo instead of text:
```php
$pdf->Image('path/to/logo.png', 15, 10, 30, 30);
```

### Modify Invoice Layout
Edit the PDF generation code in `generate_invoice_pdf.php` to customize:
- Column widths
- Font sizes
- Spacing and margins
- Additional sections

## Support

For any issues or questions:
- Check the code comments for guidance
- Review the database structure
- Ensure all file paths are correct
- Verify PHP version compatibility (PHP 7.0+ recommended)

## License

This invoice system is built using:
- TCPDF Library (GNU LGPL v3)
- Bootstrap 5 (MIT License)
- Font Awesome (CC BY 4.0)

---

**Happy Farming! 🌾**
*Kisan Bazaar - Connecting Farmers to Customers*
