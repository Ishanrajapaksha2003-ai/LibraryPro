<?php
/** Book cover pictures: 600px wide JPEGs in public/uploads/covers. */
class BookCover extends ImageStore
{
    public const FOLDER = 'covers';
    protected const MAX_SIDE = 600;
    protected const SQUARE = false;
    protected const LABEL = 'cover';
}
