<?php
class block_time_tracker extends block_base {
    //inicializacion del titulo del bloque
    public function init() {
        $this->title = "Mi Tiempo Total";
    }
 public function instance_allow_multiple() {
        return false;
    }

    // Esto permite que el bloque se pueda añadir en CUALQUIER página
    public function applicable_formats() {
        return array('all' => true);
    }
    public function get_content() {
        global $USER, $DB, $PAGE;
        //consulta bd para obtener el tiempo guardado del usuario
        if ($this->content !== null) {
            return $this->content;
        }


        $record = $DB->get_record('block_time_tracker', array('userid' => $USER->id));
        $savedSeconds = $record ? $record->timespent : 0;

        $this->content = new stdClass;
        
        // crea un div en el que se mostrara el reloj y le da estilo con css
        $this->content->text = '
            <div style="text-align: center; background: #f8f9fa; padding: 15px; border-radius: 10px; border: 1px solid #dee2e6;">
                <p style="margin-bottom: 5px; font-size: 0.9em; color: #666;">Tiempo acumulado:</p>
                <h2 id="persistent_timer" style="margin: 0; color: #007bff;">--:--:--</h2>
            </div>
            <!--Uso de JS para manipular el DOM y actualizar cada segundo-->
            <script>
                (function() {
                    let totalSeconds = ' . $savedSeconds . '; 
                    const timerElement = document.getElementById("persistent_timer");

                    function formatTime(s) {
                        let h = Math.floor(s / 3600);
                        let m = Math.floor((s % 3600) / 60);
                        let sec = s % 60;
                        return (h<10?"0":"")+h+":"+(m<10?"0":"")+m+":"+(sec<10?"0":"")+sec;
                    }

                    setInterval(() => {
                        totalSeconds++;
                        timerElement.innerHTML = formatTime(totalSeconds);/*funcion que convierte segundos a formato hh:mm:ss*/
                        
                        // Guardar cada 10 segundos
                        if (totalSeconds % 10 === 0) {
                             fetch("' . $PAGE->url->out(false) . '&update_time=" + totalSeconds);
                        }
                    }, 1000);

                    timerElement.innerHTML = formatTime(totalSeconds);
                })();
            </script>';

        // actualiza el tiempo en la base de datos cada vez que se recibe un nuevo valor desde el JS
        $new_time = optional_param('update_time', 0, PARAM_INT);
        if ($new_time > 0) {
            if ($record) {
                $record->timespent = $new_time;
                $DB->update_record('block_time_tracker', $record);
            } else {
                $DB->insert_record('block_time_tracker', (object)['userid' => $USER->id, 'timespent' => $new_time]);
            }
        }

        return $this->content;
    }
}