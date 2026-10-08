package id.sifara.attendance;

import android.content.Context;
import android.graphics.Canvas;
import android.graphics.Paint;
import android.util.AttributeSet;
import android.view.View;

public class FaceGuideOverlay extends View {
    private final Paint shadePaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint framePaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint labelPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final float density;

    public FaceGuideOverlay(Context context, AttributeSet attrs) {
        super(context, attrs);
        density = getResources().getDisplayMetrics().density;

        shadePaint.setColor(0x88000000);
        framePaint.setColor(0xFF00D99A);
        framePaint.setStyle(Paint.Style.STROKE);
        framePaint.setStrokeWidth(4 * density);
        framePaint.setStrokeCap(Paint.Cap.ROUND);
        framePaint.setStrokeJoin(Paint.Join.ROUND);
        labelPaint.setColor(0xFFFFFFFF);
        labelPaint.setTextSize(13 * density);
        labelPaint.setTextAlign(Paint.Align.CENTER);
        labelPaint.setFakeBoldText(true);
        labelPaint.setShadowLayer(4 * density, 0, density, 0xCC000000);
        setLayerType(View.LAYER_TYPE_SOFTWARE, null);
    }

    @Override
    protected void onDraw(Canvas canvas) {
        super.onDraw(canvas);

        float width = getWidth();
        float height = getHeight();
        float left = width * 0.18f;
        float right = width * 0.82f;
        float top = height * 0.12f;
        float bottom = height * 0.88f;
        float corner = Math.min(width * 0.13f, 34 * density);

        canvas.drawRect(0, 0, width, top, shadePaint);
        canvas.drawRect(0, bottom, width, height, shadePaint);
        canvas.drawRect(0, top, left, bottom, shadePaint);
        canvas.drawRect(right, top, width, bottom, shadePaint);

        // Green corner guides match the face-positioning treatment in the mobile reference.
        canvas.drawLine(left, top + corner, left, top, framePaint);
        canvas.drawLine(left, top, left + corner, top, framePaint);
        canvas.drawLine(right - corner, top, right, top, framePaint);
        canvas.drawLine(right, top, right, top + corner, framePaint);
        canvas.drawLine(left, bottom - corner, left, bottom, framePaint);
        canvas.drawLine(left, bottom, left + corner, bottom, framePaint);
        canvas.drawLine(right - corner, bottom, right, bottom, framePaint);
        canvas.drawLine(right, bottom - corner, right, bottom, framePaint);
        canvas.drawText("POSISIKAN WAJAH DI DALAM KOTAK", width / 2, top + 25 * density, labelPaint);
    }
}
