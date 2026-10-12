<?php

namespace App\Enums;

enum JivoAttachment: string
{
    /**
     * Видео
     */
    case Video = 'VIDEO';

    /**
     * Изображение
     */
    case Photo = 'PHOTO';

    /**
     * Аудио
     */
    case Audio = 'AUDIO';

    /**
     * Голосовое соолбщение
     */
    case Voice = 'VOICE';

    /**
     * Документ
     */
    case Document = 'DOCUMENT';

    /**
     * Стикер
     */
    case Sticker = 'STICKER';
}
