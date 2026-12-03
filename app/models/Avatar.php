<?php
/** Profile photos: 256px square JPEGs in public/uploads/avatars. */
class Avatar extends ImageStore
{
    public const FOLDER = 'avatars';
    protected const MAX_SIDE = 256;
    protected const SQUARE = true;
    protected const LABEL = 'photo';
}
