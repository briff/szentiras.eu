<?php
/**

 */
namespace SzentirasHu\Http\Controllers\Display\VerseParsers;

use SzentirasHu\Data\Entity\Book;

/**
 * This class represents all information we have regarding a given bible verse.
 * A given bible verse typically consists of 1 simple text. However, sometimes it contains multiple elements:
 * headings, simpleTexts, poemLines, simpleTexts again etc. So it is an ordered list of various VerseParts. 
 * They must be written one after the other with proper formatting.
 */
class VerseData
{
    public $chapter;
    public $numv;
    /**
     * @var Xref[]
     */
    public $xrefs = [];
    public $footnotes = [];
    public $gepi;
    public Book $book;
    public $poemLines;

    /** @var VersePart[] */
    public array $verseParts = [];

    function __construct($chapter, $numv)
    {
        $this->chapter = $chapter;
        $this->numv = $numv;
    }

    public function getVerseParts() {
        return $this->verseParts;
    }

    /**
     * @return VersePart[]
     */
    public function getHeadingVerseParts(): array {
        return array_filter($this->verseParts, function(VersePart $versePart) {
            return $versePart->type === VersePartType::HEADING;
        });        
    }

    public function getHeadingText()
    {
        $headings = $this->getHeadingVerseParts();
        if (count($headings) > 0) {
            $headingText = '';
            $previousOrder = null;
            foreach ($headings as $heading) {
                if ($previousOrder !== null && $heading->order - $previousOrder > 1) {
                    break;
                }
                $headingText .= $heading->content . ' ';
                $previousOrder = $heading->order;
            }
            return $headingText;
        } else {
            return null;
        }
    }

    /**
     * Get the verse text with headings formatted according to headingType.
     * The parts are separate records (paragraphs, lines), so a space separates two parts
     * when neither brings its own: "…zsoltára.</i> Az Úr", not "…zsoltára.</i>Az Úr".
     *
     * @param string|null $headingType One of: null (default = plain), 'plain', 'markdown', 'none'
     * @return string
     */
    public function getText(?string $headingType = null) : string {
        // Normalize: null -> plain
        if ($headingType === null) {
            $headingType = 'plain';
        }

        $text = '';
        foreach ($this->verseParts as $versePart) {
            if ($versePart->type == VersePartType::POEM_LINE) {
                $partText = $versePart->content . ' ';
            } else if ($versePart->type == VersePartType::HEADING) {
                if ($headingType === 'none') {
                    $partText = '';
                } elseif ($headingType === 'markdown') {
                    $hashes = str_repeat('#', max(1, $versePart->headingLevel));
                    $partText = "\n{$hashes} {$versePart->content}\n";
                } else {
                    // plain or any other value
                    $partText = $versePart->content . ' ';
                }
            } else {
                $partText = $versePart->content;
            }
            if ($text !== '' && $partText !== '' && !preg_match('/\s$/u', $text) && !preg_match('/^\s/u', $partText)) {
                $text .= ' ';
            }
            $text .= $partText;
        }
        return $text;
    }

    public function getCount() : int {
        return count($this->verseParts);
    }
}