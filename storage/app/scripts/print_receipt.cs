using System;
using System.Collections.Generic;
using System.Drawing;
using System.Drawing.Drawing2D;
using System.Drawing.Printing;
using System.Drawing.Text;
using System.Globalization;
using System.IO;
using System.Text;
using System.Web.Script.Serialization;

public class PrintReceipt
{
    public class ReceiptItem
    {
        public string name { get; set; }
        public int quantity { get; set; }
        public double price { get; set; }
    }

    public class ReceiptData
    {
        public List<ReceiptItem> items { get; set; }
        public double subtotal { get; set; }
        public double discount { get; set; }
        public double total { get; set; }
        public double amount_received { get; set; }
        public double change { get; set; }
        public string date { get; set; }
        public string payment_label { get; set; }
        public string payment_method { get; set; }
        public string client_phone { get; set; }
        public string order_id { get; set; }
        public bool is_duplicate { get; set; }
        public string order_type { get; set; }
    }

    private static GraphicsPath CreateRoundedRect(RectangleF bounds, float radius)
    {
        GraphicsPath path = new GraphicsPath();
        float d = radius * 2f;
        path.AddArc(bounds.X, bounds.Y, d, d, 180, 90);
        path.AddArc(bounds.Right - d, bounds.Y, d, d, 270, 90);
        path.AddArc(bounds.Right - d, bounds.Bottom - d, d, d, 0, 90);
        path.AddArc(bounds.X, bounds.Bottom - d, d, d, 90, 90);
        path.CloseFigure();
        return path;
    }

    public static int Main(string[] args)
    {
        if (args.Length == 0 || !File.Exists(args[0]))
        {
            Console.Error.WriteLine("Usage: print_receipt.exe <json_path>");
            return 1;
        }

        string json = File.ReadAllText(args[0], Encoding.UTF8);
        JavaScriptSerializer serializer = new JavaScriptSerializer();
        ReceiptData data = serializer.Deserialize<ReceiptData>(json);
        if (data == null || data.items == null)
        {
            Console.Error.WriteLine("Invalid receipt JSON.");
            return 1;
        }

        string exeDir = AppDomain.CurrentDomain.BaseDirectory;
        string assetsDir = Path.GetFullPath(Path.Combine(exeDir, @"..\..\..\public\assets"));
        string logoPath = Path.Combine(assetsDir, "saladay-logo.png");
        string igIconPath = Path.Combine(assetsDir, "instagram-icon.png");
        string phoneIconPath = Path.Combine(assetsDir, "phone-icon.png");
        string qrPath = Path.Combine(assetsDir, "instagram-qr.png");
        string waQrPath = Path.Combine(assetsDir, "whatsapp-qr.png");

        string printerName = "printer WD8260";
        int pageWidth = 280;
        int leftMargin = 6;
        int rightMargin = 6;
        int contentWidth = pageWidth - leftMargin - rightMargin;

        int itemCount = data.items.Count;
        bool isDuplicate = data.is_duplicate || (!string.IsNullOrEmpty(data.order_id) && data.order_id.IndexOf("DUPLICATA", StringComparison.OrdinalIgnoreCase) >= 0);
        int extraLines = (!string.IsNullOrEmpty(data.client_phone) ? 18 : 0) + (data.discount > 0 ? 16 : 0) + (isDuplicate ? 18 : 0);
        int estimatedHeight = 425 + (itemCount * 26) + extraLines;

        PrintDocument doc = new PrintDocument();
        doc.PrinterSettings.PrinterName = printerName;
        doc.PrintController = new StandardPrintController();
        doc.OriginAtMargins = false;
        doc.DefaultPageSettings.PaperSize = new PaperSize("Receipt", pageWidth, estimatedHeight);
        doc.DefaultPageSettings.Margins = new Margins(0, 0, 0, 0);

        doc.PrintPage += delegate (object sender, PrintPageEventArgs e)
        {
            Graphics g = e.Graphics;
            g.SmoothingMode = SmoothingMode.HighQuality;
            g.InterpolationMode = InterpolationMode.HighQualityBicubic;
            g.TextRenderingHint = TextRenderingHint.ClearTypeGridFit;

            Brush black = Brushes.Black;
            Brush white = Brushes.White;
            Pen penSolid = new Pen(Color.Black, 1);
            Pen penDash = new Pen(Color.Black, 1) { DashStyle = DashStyle.Dash };
            Pen penLightDash = new Pen(Color.Black, 0.7f) { DashStyle = DashStyle.Dot };

            Font fontSmall = new Font("Arial", 7.5f, FontStyle.Regular);
            Font fontPayment = new Font("Arial", 7.5f, FontStyle.Bold);
            Font fontRegular = new Font("Arial", 8.5f, FontStyle.Regular);
            Font fontBold = new Font("Arial", 8.5f, FontStyle.Bold);
            Font fontTotal = new Font("Arial", 10f, FontStyle.Bold);
            Font fontThank = new Font("Arial", 9f, FontStyle.Bold | FontStyle.Italic);

            StringFormat sfCenter = new StringFormat(StringFormat.GenericTypographic) { Alignment = StringAlignment.Center };
            StringFormat sfRight = new StringFormat(StringFormat.GenericTypographic) { Alignment = StringAlignment.Far };
            StringFormat sfLeft = new StringFormat(StringFormat.GenericTypographic) { Alignment = StringAlignment.Near };

            float y = 0;

            Action drawDash = delegate ()
            {
                g.DrawLine(penDash, leftMargin, y, pageWidth - rightMargin, y);
                y += 6;
            };

            // 1. Logo
            if (File.Exists(logoPath))
            {
                using (Image logo = Image.FromFile(logoPath))
                {
                    int logoW = 135;
                    int logoH = (int)Math.Round(logo.Height * ((double)logoW / logo.Width));
                    int logoX = (pageWidth - logoW) / 2;
                    g.DrawImage(logo, logoX, (int)y, logoW, logoH);
                    y += logoH + 8;
                }
            }
            else
            {
                g.DrawString("Saladay", new Font("Arial", 16f, FontStyle.Bold), black, pageWidth / 2f, y, sfCenter);
                y += 24;
            }

            // 2. Subtitle with side lines
            string subtitle = "Burgers • Tacos • Bowls • Salades • Jus";
            SizeF subSize = g.MeasureString(subtitle, fontSmall, contentWidth, sfCenter);
            float subTextLeft = (pageWidth - subSize.Width) / 2f;
            float subTextRight = subTextLeft + subSize.Width;
            float subLineY = y + (subSize.Height / 2f);
            if (subTextLeft - leftMargin > 10)
            {
                g.DrawLine(penSolid, leftMargin, subLineY, subTextLeft - 4, subLineY);
                g.DrawLine(penSolid, subTextRight + 4, subLineY, pageWidth - rightMargin, subLineY);
            }
            g.DrawString(subtitle, fontSmall, black, pageWidth / 2f, y, sfCenter);
            y += subSize.Height + 5;

            // 3. Contact Row: [IG] saladay.meeka | [WA] 06 03 82 29 54
            string igText = "saladay.meeka";
            string sepText = "  |  ";
            string phText = "06 03 82 29 54";
            int iconSize = 12;
            float igW = g.MeasureString(igText, fontRegular, 200, sfLeft).Width;
            float sepW = g.MeasureString(sepText, fontRegular, 50, sfLeft).Width;
            float phW = g.MeasureString(phText, fontRegular, 200, sfLeft).Width;
            float totalContactW = iconSize + 3 + igW + sepW + iconSize + 3 + phW;
            float cx = (pageWidth - totalContactW) / 2f;

            if (File.Exists(igIconPath))
            {
                using (Image igImg = Image.FromFile(igIconPath))
                {
                    g.DrawImage(igImg, (int)cx, (int)(y + 1), iconSize, iconSize);
                }
            }
            cx += iconSize + 3;
            g.DrawString(igText, fontRegular, black, cx, y, sfLeft);
            cx += igW;
            g.DrawString(sepText, fontRegular, black, cx, y, sfLeft);
            cx += sepW;
            if (File.Exists(phoneIconPath))
            {
                using (Image phImg = Image.FromFile(phoneIconPath))
                {
                    g.DrawImage(phImg, (int)cx, (int)(y + 1), iconSize, iconSize);
                }
            }
            cx += iconSize + 3;
            g.DrawString(phText, fontRegular, black, cx, y, sfLeft);
            y += 18;

            drawDash();

            // 4. Optional DUPLICATA Banner + Order Type Pill + Order Number Box
            if (isDuplicate)
            {
                g.DrawString("*** DUPLICATA ***", fontTotal, black, pageWidth / 2f, y, sfCenter);
                y += 18;
            }

            string orderBadge = data.order_type == "emporter" ? "Commande À Emporter" : "Commande Sur Place";

            string orderNumText = "N° ---";
            int parsedId;
            string rawOrderId = !string.IsNullOrEmpty(data.order_id) ? data.order_id.Trim().Split(' ')[0] : "";
            if (!string.IsNullOrEmpty(rawOrderId) && int.TryParse(rawOrderId, out parsedId))
            {
                orderNumText = "N° " + parsedId.ToString("0000", CultureInfo.InvariantCulture);
            }

            float numBoxW = 64;
            float badgeW = contentWidth - numBoxW - 6;
            float badgeH = 22;

            if (data.payment_method != "platform")
            {
                using (GraphicsPath pillPath = CreateRoundedRect(new RectangleF(leftMargin, y, badgeW, badgeH), 6))
                {
                    g.FillPath(black, pillPath);
                }
                g.DrawString(orderBadge, fontBold, white, leftMargin + badgeW / 2f, y + 4, sfCenter);
            }

            RectangleF numRect = new RectangleF(leftMargin + badgeW + 6, y, numBoxW, badgeH);
            using (GraphicsPath numPath = CreateRoundedRect(numRect, 4))
            {
                g.DrawPath(penSolid, numPath);
            }
            g.DrawString(orderNumText, fontBold, black, numRect.X + numRect.Width / 2f, y + 4, sfCenter);
            y += badgeH + 6;

            // 5. Date & Client Phone on the same line (Client larger & bold)
            g.DrawString("Date : " + data.date, fontSmall, black, leftMargin, y + 1, sfLeft);
            if (!string.IsNullOrEmpty(data.client_phone))
            {
                g.DrawString("Client : " + data.client_phone, fontBold, black, pageWidth - rightMargin, y, sfRight);
            }
            y += 18;

            // 6. Table Header (Solid Black Bar)
            float colQtyX = leftMargin + 150;
            float colPriceX = pageWidth - rightMargin - 4;
            float colMadX = colPriceX - 66;

            using (GraphicsPath hdrPath = CreateRoundedRect(new RectangleF(leftMargin, y, contentWidth, 20), 4))
            {
                g.FillPath(black, hdrPath);
            }
            g.DrawString("Produit", fontBold, white, leftMargin + 4, y + 3, sfLeft);
            g.DrawString("Qnt", fontBold, white, colQtyX, y + 3, sfCenter);
            g.DrawString(data.payment_method == "platform" ? "Prix unit." : "Prix", fontBold, white, colPriceX, y + 3, sfRight);
            y += 24;

            // 7. Items with aligned MAD column
            Action<double, Font, Brush, float> drawAlignedPrice = delegate (double val, Font f, Brush b, float yy)
            {
                g.DrawString("MAD", f, b, colMadX, yy, sfLeft);
                g.DrawString(val.ToString("0.00", CultureInfo.InvariantCulture), f, b, colPriceX, yy, sfRight);
            };

            for (int i = 0; i < data.items.Count; i++)
            {
                ReceiptItem item = data.items[i];
                RectangleF nameRect = new RectangleF(leftMargin, y, 134, 40);
                SizeF measured = g.MeasureString(item.name, fontRegular, 134);
                int rowH = Math.Max(16, (int)Math.Ceiling(measured.Height) + 2);
                g.DrawString(item.name, fontRegular, black, nameRect, sfLeft);
                g.DrawString(item.quantity.ToString(CultureInfo.InvariantCulture), fontRegular, black, colQtyX, y, sfCenter);
                drawAlignedPrice(item.price, fontRegular, black, y);
                y += rowH + 2;

                if (i < data.items.Count - 1)
                {
                    g.DrawLine(penLightDash, leftMargin, y, pageWidth - rightMargin, y);
                    y += 4;
                }
            }

            y += 2;
            drawDash();

            // 8. Summary
            g.DrawString("Sous-total :", fontRegular, black, leftMargin, y, sfLeft);
            drawAlignedPrice(data.subtotal, fontRegular, black, y);
            y += 16;

            if (data.discount > 0)
            {
                g.DrawString("Remise :", fontRegular, black, leftMargin, y, sfLeft);
                g.DrawString("MAD", fontRegular, black, colMadX, y, sfLeft);
                g.DrawString("-" + data.discount.ToString("0.00", CultureInfo.InvariantCulture), fontRegular, black, colPriceX, y, sfRight);
                y += 16;
            }

            if (data.payment_method != "platform")
            {
                g.DrawString("Montant reçu :", fontRegular, black, leftMargin, y, sfLeft);
                drawAlignedPrice(data.amount_received, fontRegular, black, y);
                y += 16;
                g.DrawString("Monnaie rendue :", fontRegular, black, leftMargin, y, sfLeft);
                drawAlignedPrice(data.change, fontRegular, black, y);
                y += 20;
            }

            // 9. Black Rounded TOTAL Bar (dynamic MAD alignment)
            float totalBarH = 26;
            using (GraphicsPath totalPath = CreateRoundedRect(new RectangleF(leftMargin, y, contentWidth, totalBarH), 6))
            {
                g.FillPath(black, totalPath);
            }
            string totalLabel = "TOTAL :";
            string totalAmount = "MAD " + data.total.ToString("0.00", CultureInfo.InvariantCulture);
            float totalLeft = leftMargin + 8;
            float totalRight = pageWidth - rightMargin - 8;
            g.DrawString(totalLabel, fontTotal, white, totalLeft, y + 5, sfLeft);
            g.DrawString(totalAmount, fontTotal, white, totalRight, y + 5, sfRight);
            if (!string.IsNullOrWhiteSpace(data.payment_label))
            {
                float paymentLeft = totalLeft + g.MeasureString(totalLabel, fontTotal).Width;
                float paymentRight = totalRight - g.MeasureString(totalAmount, fontTotal).Width;
                g.DrawString(data.payment_label, fontPayment, white, (paymentLeft + paymentRight) / 2f, y + 8, sfCenter);
            }
            y += totalBarH + 10;

            // 10. Merci de votre visite !
            string merciText = "Merci de votre visite !";
            SizeF merciSize = g.MeasureString(merciText, fontThank, contentWidth, sfCenter);
            float mLeft = (pageWidth - merciSize.Width) / 2f;
            float mRight = mLeft + merciSize.Width;
            float mLineY = y + (merciSize.Height / 2f);
            if (mLeft - leftMargin > 12)
            {
                g.DrawLine(penSolid, leftMargin, mLineY, mLeft - 6, mLineY);
                g.DrawLine(penSolid, mRight + 6, mLineY, pageWidth - rightMargin, mLineY);
            }
            g.DrawString(merciText, fontThank, black, pageWidth / 2f, y, sfCenter);
            y += merciSize.Height + 10;

            // 11. Bottom 3-Column Footer: [Instagram QR] | Fidélité Saladay | [WhatsApp QR]
            int qrSize = 56;
            float leftQrX = leftMargin;
            float rightQrX = pageWidth - rightMargin - qrSize;
            float leftSepX = leftQrX + qrSize + 4;
            float rightSepX = rightQrX - 4;
            float midCenterX = (leftSepX + rightSepX) / 2f;

            if (File.Exists(qrPath))
            {
                using (Image qrImg = Image.FromFile(qrPath))
                {
                    g.DrawImage(qrImg, (int)leftQrX, (int)y, qrSize, qrSize);
                }
            }
            g.DrawString("Instagram", new Font("Arial", 7f, FontStyle.Bold), black, leftQrX + (qrSize / 2f), y + qrSize + 2, sfCenter);

            g.DrawLine(penSolid, leftSepX, y + 4, leftSepX, y + qrSize + 10);

            g.DrawString("Fidélité Saladay", new Font("Arial", 9f, FontStyle.Bold), black, midCenterX, y + 8, sfCenter);
            g.DrawString("Scannez le QR code et", new Font("Arial", 7f, FontStyle.Regular), black, midCenterX, y + 26, sfCenter);
            g.DrawString("cumulez vos points !", new Font("Arial", 7f, FontStyle.Regular), black, midCenterX, y + 38, sfCenter);

            g.DrawLine(penSolid, rightSepX, y + 4, rightSepX, y + qrSize + 10);

            if (File.Exists(waQrPath))
            {
                using (Image waQrImg = Image.FromFile(waQrPath))
                {
                    g.DrawImage(waQrImg, (int)rightQrX, (int)y, qrSize, qrSize);
                }
            }
            g.DrawString("WhatsApp", new Font("Arial", 7f, FontStyle.Bold), black, rightQrX + (qrSize / 2f), y + qrSize + 2, sfCenter);
            y += qrSize + 16;

            e.HasMorePages = false;
        };

        doc.Print();
        doc.Dispose();
        return 0;
    }
}
