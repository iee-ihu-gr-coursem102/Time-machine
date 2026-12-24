<?php
/*
* ImageStoreTest.php
*
* Το κατέβασμα και η αποθήκευση των εικόνων. Το «internet» είναι το FakeHttpClient:
* δίνει πάντα μια μικρή εικόνα JPEG, χωρίς να βγαίνουμε στ' αλήθεια έξω.
*/
class ImageStoreTest extends TestCase
{
    public function test_image_is_downloaded_once_and_saved(): void
    {
        $photo = $this->makePhoto(1955);
        $this->assertTrue($this->services->images->ensure($photo));
        $saved = $this->services->photos->find($photo->id());
        // η διαδρομή γράφτηκε στη βάση και το αρχείο υπάρχει
        $this->assertNotNull($saved->imagePath());
        $this->assertCount(1, $this->http->urls);
        // δεύτερη φορά: δεν ξανακατεβαίνει, υπάρχει ήδη στον δίσκο
        $this->assertTrue($this->services->images->ensure($saved));
        $this->assertCount(1, $this->http->urls);
    }
    public function test_response_is_a_jpeg_file(): void
    {
        $photo = $this->makePhoto(1960);
        $response = $this->services->images->response($photo);
        $this->assertSame(200, $response->status());
        $this->assertNotNull($response->filePath());
        $this->assertSame('image/jpeg', getimagesize($response->filePath())['mime']);
    }
}
