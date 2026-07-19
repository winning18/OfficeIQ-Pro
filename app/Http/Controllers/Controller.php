<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Keep a content box inside its image bounds: non-negative origin,
     * at least 1px in each dimension, and never overflowing the image.
     *
     * @return array{0: int, 1: int, 2: int, 3: int} [contentX, contentY, contentWidth, contentHeight]
     */
    protected function clampContentBox(
        int $imageWidth,
        int $imageHeight,
        int $contentX,
        int $contentY,
        int $contentWidth,
        int $contentHeight
    ): array {
        $contentX = max(0, $contentX);
        $contentY = max(0, $contentY);
        $contentWidth = max(1, $contentWidth);
        $contentHeight = max(1, $contentHeight);

        if ($contentX >= $imageWidth) {
            $contentX = 0;
        }

        if ($contentY >= $imageHeight) {
            $contentY = 0;
        }

        $contentWidth = min($contentWidth, $imageWidth - $contentX);
        $contentHeight = min($contentHeight, $imageHeight - $contentY);

        return [$contentX, $contentY, $contentWidth, $contentHeight];
    }
}
