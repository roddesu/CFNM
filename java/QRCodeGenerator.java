import com.google.zxing.BarcodeFormat;
import com.google.zxing.EncodeHintType;
import com.google.zxing.client.j2se.MatrixToImageWriter;
import com.google.zxing.common.BitMatrix;
import com.google.zxing.qrcode.QRCodeWriter;
import com.google.zxing.qrcode.decoder.ErrorCorrectionLevel;

import java.nio.file.Path;
import java.nio.file.Paths;
import java.util.HashMap;
import java.util.Map;

/**
 * CFNM QR Code Generator
 *
 * Usage: java -jar qr-generator.jar <equipment_id> <qr_hash> <output_path>
 *
 * QR payload format: CFNM:EQUIP:<equipment_id>:<qr_hash>
 * Output: 300x300 PNG at the specified output_path
 * Exit code 0 = success, 1 = failure
 */
public class QRCodeGenerator {

    private static final int    WIDTH  = 300;
    private static final int    HEIGHT = 300;
    private static final String FORMAT = "PNG";

    public static void main(String[] args) {
        if (args.length < 3) {
            System.err.println("Usage: java -jar qr-generator.jar <equipment_id> <qr_hash> <output_path>");
            System.exit(1);
        }

        String equipId  = args[0].trim();
        String qrHash   = args[1].trim();
        String outPath  = args[2].trim();

        // Validate inputs
        if (!equipId.matches("\\d+")) {
            System.err.println("ERROR: equipment_id must be a positive integer");
            System.exit(1);
        }
        if (!qrHash.matches("[a-f0-9]{32}")) {
            System.err.println("ERROR: qr_hash must be a 32-character hex string");
            System.exit(1);
        }

        String payload = "CFNM:EQUIP:" + equipId + ":" + qrHash;

        Map<EncodeHintType, Object> hints = new HashMap<>();
        hints.put(EncodeHintType.ERROR_CORRECTION, ErrorCorrectionLevel.H);
        hints.put(EncodeHintType.MARGIN, 2);
        hints.put(EncodeHintType.CHARACTER_SET, "UTF-8");

        try {
            QRCodeWriter writer = new QRCodeWriter();
            BitMatrix matrix = writer.encode(payload, BarcodeFormat.QR_CODE, WIDTH, HEIGHT, hints);

            Path path = Paths.get(outPath);
            // Ensure parent directory exists
            path.getParent().toFile().mkdirs();

            MatrixToImageWriter.writeToPath(matrix, FORMAT, path);

            System.out.println("OK:" + outPath);
            System.exit(0);

        } catch (Exception e) {
            System.err.println("ERROR: " + e.getMessage());
            e.printStackTrace();
            System.exit(1);
        }
    }
}
