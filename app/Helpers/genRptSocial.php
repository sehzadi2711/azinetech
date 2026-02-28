<?php
namespace App\Helpers;
use Illuminate\Support\Facades\Session;

use PDF;
use File;

class genRptSocial{

    static function social($getData){

        $html = '';
        $totTrans = count($getData);
        $totPages = ceil(count($getData)/3);
        $pageNo = 1;
        $newPage = 0;

        $html .= '<div class="content-1">';
            $html .= '<h3 class="idmaml m-0 font-weight-bold">IDM<span>aml</span></h3>';

            $transSt = collect($getData);
            if($transSt->where('trans_status','No Match')->count() > 0){
                $html .= '<h6 class="text-warning"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDo2Mzk2OTEyMDI1NTkxMUVFOTc2OUE0MTFGNjRBMzQ2MyIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDo2Mzk2OTEyMTI1NTkxMUVFOTc2OUE0MTFGNjRBMzQ2MyI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjYzOTY5MTFFMjU1OTExRUU5NzY5QTQxMUY2NEEzNDYzIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjYzOTY5MTFGMjU1OTExRUU5NzY5QTQxMUY2NEEzNDYzIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+W3adDwAAAvJJREFUeNrsmWuITGEYx88xZuzaQUshbJKy5X4vW+SSki0lhfJhw7aUhBJpaZWiqE3i6/oixCcloVBIjOvQSsllXT6shFw2hPF/mv/UdNrG+7znPdbmPPVrOtOc877/9znvc3nH77g8y+vO1sPr5hYLiAXEAmIBXWs9HT5nKJgMasAEUAX6gl/gI3gJ7oIrIAvawY9/QUASzAC1YDwYQTHpwO+GUdRYCjkNboJcmMH9kJl4ClgN5oJq5b0PwHnQAh52hQfqwXquuo2Nozdmgv3g2N8SUAa2gXVgQMjXzwfTQTMYDA6An1EKSICdXPneDoOJTL6JgpqjDKP1EUy+YP1AI1gSlQck0uxQTP4puMBFWsDI9CfrD3aDVvDIpQcqwEbDSYjdore2gi1gremEYKO4v5KuBPhMTosU3roILoH34B04wwRmaivBGFcCysFyRh9T+xq4lmz8TXG/eHyFiRdMBEj2XKzckBWG35WypWCICwHiykrl4KlOwm+Z8hmy3ya6EDDJIiSmOOnieillUSlPdSGg2lJA8fvbyzSqBILHcBcCBlpWqMkS16ZW6UJAwrLGSpS41pQuoQV8shg4HcjYacvy47MLAc8tBp4G5oM+ZKFl2d3uohbKWgw8CBxi/pANPIefWmt14YGsRe8qmfcFy4g34LVF6/iFLWdoAY9BRjn4MxZkq0Ad2EwhGrvKsUML+ACOKlfwDrhddH2NPbDGg4dNAoiJAGnxzikbbzmZGB3of6sU92fYS+RcCCg0JwfBd8PfSwmwHcxjM9OoyOjy7u8Fb112ZOLS42A2WGZ4Ty3RWgs97rwnlr2wC1z3orOzYB/oiKqpl7i8AdyIYPLyzm/y8keQkZ1KFDZYAzil2BOlTFb7CFij6JtDCRC7zwH3eCGOBb38GWkTj2qe2DzAd/AvZQ3Pcgqn0uUGBdo9JqoTFGFtLk6nMyy62vhKjWQzkuukQcnRYye9/MHuq7CD+/H/xLGAWEAsIBbwXwv4LcAAXQ6Kxt30bi0AAAAASUVORK5CYII=" alt="no-match-found-img"/><span>No Match</span></h6>';
            }else if($transSt->where('trans_status','Not Found')->count() > 0){
                $html .= '<h6 class="text-warning"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDo2Mzk2OTEyMDI1NTkxMUVFOTc2OUE0MTFGNjRBMzQ2MyIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDo2Mzk2OTEyMTI1NTkxMUVFOTc2OUE0MTFGNjRBMzQ2MyI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjYzOTY5MTFFMjU1OTExRUU5NzY5QTQxMUY2NEEzNDYzIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjYzOTY5MTFGMjU1OTExRUU5NzY5QTQxMUY2NEEzNDYzIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+W3adDwAAAvJJREFUeNrsmWuITGEYx88xZuzaQUshbJKy5X4vW+SSki0lhfJhw7aUhBJpaZWiqE3i6/oixCcloVBIjOvQSsllXT6shFw2hPF/mv/UdNrG+7znPdbmPPVrOtOc877/9znvc3nH77g8y+vO1sPr5hYLiAXEAmIBXWs9HT5nKJgMasAEUAX6gl/gI3gJ7oIrIAvawY9/QUASzAC1YDwYQTHpwO+GUdRYCjkNboJcmMH9kJl4ClgN5oJq5b0PwHnQAh52hQfqwXquuo2Nozdmgv3g2N8SUAa2gXVgQMjXzwfTQTMYDA6An1EKSICdXPneDoOJTL6JgpqjDKP1EUy+YP1AI1gSlQck0uxQTP4puMBFWsDI9CfrD3aDVvDIpQcqwEbDSYjdore2gi1gremEYKO4v5KuBPhMTosU3roILoH34B04wwRmaivBGFcCysFyRh9T+xq4lmz8TXG/eHyFiRdMBEj2XKzckBWG35WypWCICwHiykrl4KlOwm+Z8hmy3ya6EDDJIiSmOOnieillUSlPdSGg2lJA8fvbyzSqBILHcBcCBlpWqMkS16ZW6UJAwrLGSpS41pQuoQV8shg4HcjYacvy47MLAc8tBp4G5oM+ZKFl2d3uohbKWgw8CBxi/pANPIefWmt14YGsRe8qmfcFy4g34LVF6/iFLWdoAY9BRjn4MxZkq0Ad2EwhGrvKsUML+ACOKlfwDrhddH2NPbDGg4dNAoiJAGnxzikbbzmZGB3of6sU92fYS+RcCCg0JwfBd8PfSwmwHcxjM9OoyOjy7u8Fb112ZOLS42A2WGZ4Ty3RWgs97rwnlr2wC1z3orOzYB/oiKqpl7i8AdyIYPLyzm/y8keQkZ1KFDZYAzil2BOlTFb7CFij6JtDCRC7zwH3eCGOBb38GWkTj2qe2DzAd/AvZQ3Pcgqn0uUGBdo9JqoTFGFtLk6nMyy62vhKjWQzkuukQcnRYye9/MHuq7CD+/H/xLGAWEAsIBbwXwv4LcAAXQ6Kxt30bi0AAAAASUVORK5CYII=" alt="no-match-found-img"/><span>Not Found</span></h6>';
            }else if($transSt->where('trans_status','Match')->count() > 0){
                $html .= '<h6 class="text-success"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDo5QjBBQjU4MjI1NTkxMUVFOTkwMkY4MTdEQzMxQUI2QyIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDo5QjBBQjU4MzI1NTkxMUVFOTkwMkY4MTdEQzMxQUI2QyI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjlCMEFCNTgwMjU1OTExRUU5OTAyRjgxN0RDMzFBQjZDIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjlCMEFCNTgxMjU1OTExRUU5OTAyRjgxN0RDMzFBQjZDIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+4eTgJwAAAtxJREFUeNrsmU1IVUEUx+/LPhevNMMysGwTRV8kWBBoPq1N0CKIiLQS+oRqKY82oREk2q6kjBZREcErjaI2FX0IQhFIUBJutNzkwt6Tikqr13/oSI/LnXvn3TnzRJwDv4V3xvH/nzt35swxkk6nnckc05xJHtaANWANWAMTG9ODOpS8bFUdqwjEQBVYC4pBFETAVzAEesFz8AQMqgw6uLFBz4BCrADHwU6wUNKnECwFG0A9SIF74Dx4PVFLaBZoAq/AMR/xXpEP9oFuMlGQawPLwCNwipZJ2JhBb+8FKMuVgVW0hisYv8XVNCGbTRtYAu7TG+CO+aATrDdlYCa4YUj8eIhv4VY230Q2BhqYl40sloNmbgOlIM4o8ju4Bn5K2g/Slstm4ITmbpMZQnQd2A/2gjGJrjiXgXlgD5P4URqrg35OgFow4tF3m8r3pmKgEixiED9GM9/hei5MPPboP5tMaBuoYhD/i1KIhEfbIR+hMQ4D6xT6fAiYebHeb3q0HQaXwRzJ767kMFAa0J4gk3HJmq/1Ed+ukOFqZ6P5AeLrSGgLTchZ1wd7J6R4EXkcBmTRA3a5njXTmOLQO6Apnu0gS8nuOqDa4/kZUA5uM4j/zWFgQPJ8AbgLtni09THN/BCHgTc+bVHa12sCxjgSctm85zDwLKB93ES1j/hLIZf4Uw4D4rb0KaDPXDLhPniOaoj/AR5yGBiR7ONeOVNnxq1KiL+oscE8AP1c2ai4eH9RNCG2zqua4v/QucKWTg9kcckopNRBJ65QtYP1RnYOdOXgRia24JMmrpSjlDb0GxSfBLvBZ1NViY9guyETw2AHpShG60Lv6ODiXE5vwVbnX93UMW3AoTcg/mCT4u7kd1e4QLe+njAD6NRGxeW8kaoHbSp5iytBvA42UcEgGVYER3Va5Cuivnna+V9eXwMWZ1QyvtFp3ksnu3J5PSgi9v/E1oA1YA1YA1PawF8BBgDnrY4PHphglgAAAABJRU5ErkJggg==" alt="match-found"/><span>Match</span></h6>';
            }else if($transSt->where('trans_status','Found')->count() > 0){
                $html .= '<h6 class="text-success"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDo5QjBBQjU4MjI1NTkxMUVFOTkwMkY4MTdEQzMxQUI2QyIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDo5QjBBQjU4MzI1NTkxMUVFOTkwMkY4MTdEQzMxQUI2QyI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjlCMEFCNTgwMjU1OTExRUU5OTAyRjgxN0RDMzFBQjZDIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjlCMEFCNTgxMjU1OTExRUU5OTAyRjgxN0RDMzFBQjZDIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+4eTgJwAAAtxJREFUeNrsmU1IVUEUx+/LPhevNMMysGwTRV8kWBBoPq1N0CKIiLQS+oRqKY82oREk2q6kjBZREcErjaI2FX0IQhFIUBJutNzkwt6Tikqr13/oSI/LnXvn3TnzRJwDv4V3xvH/nzt35swxkk6nnckc05xJHtaANWANWAMTG9ODOpS8bFUdqwjEQBVYC4pBFETAVzAEesFz8AQMqgw6uLFBz4BCrADHwU6wUNKnECwFG0A9SIF74Dx4PVFLaBZoAq/AMR/xXpEP9oFuMlGQawPLwCNwipZJ2JhBb+8FKMuVgVW0hisYv8XVNCGbTRtYAu7TG+CO+aATrDdlYCa4YUj8eIhv4VY230Q2BhqYl40sloNmbgOlIM4o8ju4Bn5K2g/Slstm4ITmbpMZQnQd2A/2gjGJrjiXgXlgD5P4URqrg35OgFow4tF3m8r3pmKgEixiED9GM9/hei5MPPboP5tMaBuoYhD/i1KIhEfbIR+hMQ4D6xT6fAiYebHeb3q0HQaXwRzJ767kMFAa0J4gk3HJmq/1Ed+ukOFqZ6P5AeLrSGgLTchZ1wd7J6R4EXkcBmTRA3a5njXTmOLQO6Apnu0gS8nuOqDa4/kZUA5uM4j/zWFgQPJ8AbgLtni09THN/BCHgTc+bVHa12sCxjgSctm85zDwLKB93ES1j/hLIZf4Uw4D4rb0KaDPXDLhPniOaoj/AR5yGBiR7ONeOVNnxq1KiL+oscE8AP1c2ai4eH9RNCG2zqua4v/QucKWTg9kcckopNRBJ65QtYP1RnYOdOXgRia24JMmrpSjlDb0GxSfBLvBZ1NViY9guyETw2AHpShG60Lv6ODiXE5vwVbnX93UMW3AoTcg/mCT4u7kd1e4QLe+njAD6NRGxeW8kaoHbSp5iytBvA42UcEgGVYER3Va5Cuivnna+V9eXwMWZ1QyvtFp3ksnu3J5PSgi9v/E1oA1YA1YA1PawF8BBgDnrY4PHphglgAAAABJRU5ErkJggg==" alt="match-found"/><span>Found</span></h6>';
            }else{
                $html .= '<h6 class="text-danger"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDoxMEE4RjdEODI1NTkxMUVFQTBFN0Y0MjI3MTk4QTM3RSIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDoxMEE4RjdEOTI1NTkxMUVFQTBFN0Y0MjI3MTk4QTM3RSI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjEwQThGN0Q2MjU1OTExRUVBMEU3RjQyMjcxOThBMzdFIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjEwQThGN0Q3MjU1OTExRUVBMEU3RjQyMjcxOThBMzdFIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+iCiGrwAAAxlJREFUeNrsmc1rE0EYxjelMWAKGlS8iKJ4EFGLXhRFBSu2jVjQgx8VrV8Xsb2IJw8ehPoXiCcvFdJ6EapUrS0JCj1YC4ogiij41eJBy1YQgqWgz+ATGJbdmdnsbNLCvvCDdmbe3ffZnXln3k3qe36Xs5CtwVnglghIBCQCEgH1tUbL18uBbWAjWAWWsn0GTIK34CVw55uAA6AT7ANNmrG/QQn0g5F6T6Gd4BG4CzoMgnc4poM+Q2BrvQRcYwA7Ij6AIrhS6yk0AFotrp2rYAO4UAsBg2BPDAnlCMiAU3FOoZsxBV+xg6A3LgGHmGlUb7PB8J6qN38R7LYtQNzwliaziNxe5jQIsgzHuJqMddu2gEsgq9i8ZplR8mAx8VqlPc+xs/T1sxWma8FUQLfizbwGm8EUeAXa+aRlEVm2tXOMGLuJvumAa1+2JUAs2mWKqfMGfJLahkEbA14k0ca+in2mb9CbXQOabQhQ5XtxxjkJ+jztT+iXJa1sk62PvjNV3tt4H9ii6RcL8jT/7pLaR6T/vWeeO5zjukNdsw0Bqw3GVESkJDGVQJ0qgxe23sYUWmK40F0Gdi9gzSxnn2nwwlbaEBDmuDHHI8E6n7617JsLcb20DQFlw5s1UayoDSZ8+ifY16jIPH61Q2QBPw2DF0+rBYwqxom+/UyrJrXDNxsCPoQIvuTpe0pkK3Js2uBNvLMh4Lmmf5KHL2/wBbCXFDx9JfpMRby3kYAhTREvnvCYp72fJ1eXdLJNtjH65hTXH7Yh4CsYV6TOLs8ZXtS6Jzyp0mXbgNTWS19XEfy0rRR5HTwM6PvFknCauf5YQFCi7TjPTT/oo9oPbpgElgrx+4CulMxJgToRxz0AZ2xXZOfBX81ObLLD6saVWZVZLynFFDnqxG+HQ2yeoYt6kcN7Ygz+LHgR94ctkdPPaaZTWPvDxX8/rGO1X+YGWdeOWwj+mfP/695oNc5RPi2+Z43bY7LlBxwTujnnv1QbhI2v0wXSQkHbWYhkfKbJR761x1xPkc3m7wNFW0HVagrNC0sEJAISAYmA+to/AQYAGkGdI0Zt1kAAAAAASUVORK5CYII=" alt="failed"/><span>Failed</span></h6>';
            }
        $html .= '</div>';

        foreach ($getData as $key => $row) {
            $record = $key+1;
            $res = $record % 3;

            $html .= '<table class="trans-detail-tbl">';
                $html .= '<tr>';
                    $html .= '<td><strong>Trans Id:</strong>: '.$row->trans_id.'</td>';
                    $html .= '<td><strong>Request At:</strong>: '.$row->request_id.'</td>';
                    $html .= '<td rowspan="1" style="width:150px;">';
                        if($row->trans_status == 'No Match'){
                            $html .= '<h6 class="text-warning text-warning-label"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDoyMzRDMzI1MDI1NTgxMUVFQTk3RERDM0FBN0MxRjc4MCIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDoyMzRDMzI1MTI1NTgxMUVFQTk3RERDM0FBN0MxRjc4MCI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjIzNEMzMjRFMjU1ODExRUVBOTdEREMzQUE3QzFGNzgwIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjIzNEMzMjRGMjU1ODExRUVBOTdEREMzQUE3QzFGNzgwIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+eFoFSQAAA5BJREFUeNrsmV1IFUEUx++1AimwrIy+sCysKMtejBQrHzIrM3qIvst6CrIPiigqrKzHkoqKeirIoKAH0SvRl1iWSvaSIRSCZWUJZWKZfYBa/4H/0mHxrnvvznqR9sCPnd27OzP/3Zkz58z1/6hc6BvIFuUb4OYJ8AR4AjwBkbXBmutbRGaDRBAPusFb0ADqwGNQratBv4aFbCTIA5vZaTv2ElwD50FnJAXsBsdBrLjWBepBE/ii2gBxIAEkmZ5vAQdBUX8PoeHgJlgqrj3iW70DPgZ5bjLIArkgFYzjM0v4BfvlC0wFD8FEnj8Fh0BFiPUoIafFV6nj/PnqphcaBZ6JzheC+WF0XtldTnZj+CTzZUS5KaBCjPcDYL8GR7IFnGV5Ogi4JeAk35jx5k9pdL97wS2Wl1OU1jkwHnwQY3WuS+uS8kpjwS8wAvzW9QVOiPIaFxfWXB6jwR5dQ2iYqDjAFbU3i+fCtNKirkxwEcwM8vs98IJlbQJyxHpRaHHfEbATlIBVvfy+jB3cAc5Y1HNODNsUHQIW89jGxSqYqQXpD8vFJhGq87fF+QWLegKiniwdAubw2FcAVgXSxXkx32CyqfM5fbjKz4yVZNuOBEzgscHGvdUc54bVguemzpfZqOcVjzN0CIjhsdWmJ3kApoF2ce0732aZzTpaRewUkYQmzlS3EZFqT7jsCOgQcb8dW8f5EMNYv4OuuBxsDSHm8jERcizACI3tJCtqjN8wOYBZoIfnV22KSBSJj2MB9Tym9XGfcpWl4nwBeA3eM/aXIjZZ1BNL0bJtRwLKxbhOtbhvhanzT0zeKFX497UW9WSDQSzf15GRlbBhP6PGmiD3HWUwVsE5YLZargvZ/ApWaaqxHlTpikavg40sTwLvXPJe6dy18DHXLtAlQPnjNyzX2JgP4VoTX1A38+5OHXPAqNgIwNRYPuZC56+w88p22d1uCWUh2wcaxefdrrHzKt/YxnIluORWTpwBfrJ8mRPXqanINJ/lZjsRqBMBzdyFaON5AWP8lDA6nsbgL4/n6uvOYzrpmgAfM6Yk4eIy6SJViLxaBH+92WiwnptfVWJdKeWGQUt/bGxJyydDxLV2ilRey9haHAOmMDcYKu79Bg4zzQzLdGzuxjN/3cAdBbtDsYj7QZ+cNO7X+DdrNIdTBodDAodMD1fVRt+/7XUVInTpaNTv/U/sCfAEeAI8Af+1gL8CDADsQcVGp2EEEwAAAABJRU5ErkJggg==" alt="no-match"/><span>'.$row->trans_status.'</span></h6>';
                        }elseif($row->trans_status == 'Not Found'){
                            $html .= '<h6 class="text-warning text-warning-label"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDoyMzRDMzI1MDI1NTgxMUVFQTk3RERDM0FBN0MxRjc4MCIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDoyMzRDMzI1MTI1NTgxMUVFQTk3RERDM0FBN0MxRjc4MCI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjIzNEMzMjRFMjU1ODExRUVBOTdEREMzQUE3QzFGNzgwIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjIzNEMzMjRGMjU1ODExRUVBOTdEREMzQUE3QzFGNzgwIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+eFoFSQAAA5BJREFUeNrsmV1IFUEUx++1AimwrIy+sCysKMtejBQrHzIrM3qIvst6CrIPiigqrKzHkoqKeirIoKAH0SvRl1iWSvaSIRSCZWUJZWKZfYBa/4H/0mHxrnvvznqR9sCPnd27OzP/3Zkz58z1/6hc6BvIFuUb4OYJ8AR4AjwBkbXBmutbRGaDRBAPusFb0ADqwGNQratBv4aFbCTIA5vZaTv2ElwD50FnJAXsBsdBrLjWBepBE/ii2gBxIAEkmZ5vAQdBUX8PoeHgJlgqrj3iW70DPgZ5bjLIArkgFYzjM0v4BfvlC0wFD8FEnj8Fh0BFiPUoIafFV6nj/PnqphcaBZ6JzheC+WF0XtldTnZj+CTzZUS5KaBCjPcDYL8GR7IFnGV5Ogi4JeAk35jx5k9pdL97wS2Wl1OU1jkwHnwQY3WuS+uS8kpjwS8wAvzW9QVOiPIaFxfWXB6jwR5dQ2iYqDjAFbU3i+fCtNKirkxwEcwM8vs98IJlbQJyxHpRaHHfEbATlIBVvfy+jB3cAc5Y1HNODNsUHQIW89jGxSqYqQXpD8vFJhGq87fF+QWLegKiniwdAubw2FcAVgXSxXkx32CyqfM5fbjKz4yVZNuOBEzgscHGvdUc54bVguemzpfZqOcVjzN0CIjhsdWmJ3kApoF2ce0732aZzTpaRewUkYQmzlS3EZFqT7jsCOgQcb8dW8f5EMNYv4OuuBxsDSHm8jERcizACI3tJCtqjN8wOYBZoIfnV22KSBSJj2MB9Tym9XGfcpWl4nwBeA3eM/aXIjZZ1BNL0bJtRwLKxbhOtbhvhanzT0zeKFX497UW9WSDQSzf15GRlbBhP6PGmiD3HWUwVsE5YLZargvZ/ApWaaqxHlTpikavg40sTwLvXPJe6dy18DHXLtAlQPnjNyzX2JgP4VoTX1A38+5OHXPAqNgIwNRYPuZC56+w88p22d1uCWUh2wcaxefdrrHzKt/YxnIluORWTpwBfrJ8mRPXqanINJ/lZjsRqBMBzdyFaON5AWP8lDA6nsbgL4/n6uvOYzrpmgAfM6Yk4eIy6SJViLxaBH+92WiwnptfVWJdKeWGQUt/bGxJyydDxLV2ilRey9haHAOmMDcYKu79Bg4zzQzLdGzuxjN/3cAdBbtDsYj7QZ+cNO7X+DdrNIdTBodDAodMD1fVRt+/7XUVInTpaNTv/U/sCfAEeAI8Af+1gL8CDADsQcVGp2EEEwAAAABJRU5ErkJggg==" alt="no-match"/><span>'.$row->trans_status.'</span></h6>';
                        }elseif($row->trans_status == 'Match'){
                            $html .= '<h6 class="text-success text-success-label"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDpDNDIyRUY5NjI1NTcxMUVFOTFCQURCRkM1MUIxOUNGMyIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDpDNDIyRUY5NzI1NTcxMUVFOTFCQURCRkM1MUIxOUNGMyI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOkM0MjJFRjk0MjU1NzExRUU5MUJBREJGQzUxQjE5Q0YzIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOkM0MjJFRjk1MjU1NzExRUU5MUJBREJGQzUxQjE5Q0YzIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+r4iM+gAAA5hJREFUeNrsmVtsDVEUhk+FCqVoIw1KeEClFEnxIKRotXVpS6RP6prUrR5IhQekiETVA1GlNCFB4hJUXKruIupW2qREQ5C0aLQPbi/S4Ph38k+yMjmXOWf2VBqzki979Zx9ZtY/s/faa+9GeL1eT2e2Lp5Obq4AV4ArwBXwb61rsA6DH5dYvVYUyAApYKz6KejLh/QdfAIvwX1wDbRYuWjzpA32BFiwQWA9yAP9/fSJBvFgIlgK2sFpsBc8d/QNBLFCsB30EJ99Y1BvQCv4DWLBMDAeDASRFKwoBevAr44UoAI+zyFjmBoWR0E1Rfi7XwoDX8TPCkAayAGNHTGJ1biuE8Grm6aDTHAmQPAePuWbYDFIolhlI0E9mNARAh7xhspOgkRwPYzrNPAhbOXf3UENh5pjAipF8GVgIfhjcx7tACvEELvrlIBckE3/ClijMZ0fBkX0h4D9ugVEgCP0v4IsB9akbeChmNhDdQpYzVzuYR7/43HGcoVfrFNAocg4lRoCTeM1e5o+/wBOCDExOgQkitdZpiH42cxaqkbZ5OP7fcLP0SEgVfiXbQafabrGAx99asFn+tN1CEgSr/e9zeCvir/nioXMbDXi7dsWEM/2dYA+qojrE+D7dFPwWUHe5lu2A3QIiBbp05eNYan8Tixy0mayTpLj+lKQe35h20uHAK9YC3xZLFdQlTGeguGm+SOHyTxw0eK6I+9tS4BRnPlLaWrpN3YdvSlCFXwJ4IboNz+EFBzL9oeOcrqJbUKAPnv4MIo5FxpNr38BuBDChDeG4kcdb6CWbRwYHaDfbrBW9I2iPwecCyF4NXwm06/TIaDa9CQDWSnrGMNmsfALxVJFRqvWIaBJ7FtXWuh/gEGo/W9VGOuFMZ/arYi3WguViKGxykL/W5zMoVoS6yRlFeCnLgGnxIRSJwn9HKpGzwq/SPeGJo9tZJhbyGBWDkbQ3wzadAu4Aw7RT9ZUVhumjmby6T8DO53aE6vxf49+NkXFaXjyW+irc6QZTp9KpIiNt/JfgeVhXCeDJxP5YtFKDnIso0WAsmlMlx5O6AoGs5FnO938/G4UTyBuM8UaC2MVM1BzqIHYOVosYJ4uZkWqgtnF71q4d2jj/jmGpw3mM59WnguVhxuE3bPRKrIELANTRB0fqJZ/AY6Dg1YKNicFGHaMqIJvKhjHfbRq1TlqPd9IA7eRT3Slrwj3/8SuAFeAK8AV8F8L+CvAAFe5r+tgXN8bAAAAAElFTkSuQmCC" alt="match"/><span>'.$row->trans_status.'</span></h6>';
                        }elseif($row->trans_status == 'Found'){
                            $html .= '<h6 class="text-success text-success-label"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDpDNDIyRUY5NjI1NTcxMUVFOTFCQURCRkM1MUIxOUNGMyIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDpDNDIyRUY5NzI1NTcxMUVFOTFCQURCRkM1MUIxOUNGMyI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOkM0MjJFRjk0MjU1NzExRUU5MUJBREJGQzUxQjE5Q0YzIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOkM0MjJFRjk1MjU1NzExRUU5MUJBREJGQzUxQjE5Q0YzIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+r4iM+gAAA5hJREFUeNrsmVtsDVEUhk+FCqVoIw1KeEClFEnxIKRotXVpS6RP6prUrR5IhQekiETVA1GlNCFB4hJUXKruIupW2qREQ5C0aLQPbi/S4Ph38k+yMjmXOWf2VBqzki979Zx9ZtY/s/faa+9GeL1eT2e2Lp5Obq4AV4ArwBXwb61rsA6DH5dYvVYUyAApYKz6KejLh/QdfAIvwX1wDbRYuWjzpA32BFiwQWA9yAP9/fSJBvFgIlgK2sFpsBc8d/QNBLFCsB30EJ99Y1BvQCv4DWLBMDAeDASRFKwoBevAr44UoAI+zyFjmBoWR0E1Rfi7XwoDX8TPCkAayAGNHTGJ1biuE8Grm6aDTHAmQPAePuWbYDFIolhlI0E9mNARAh7xhspOgkRwPYzrNPAhbOXf3UENh5pjAipF8GVgIfhjcx7tACvEELvrlIBckE3/ClijMZ0fBkX0h4D9ugVEgCP0v4IsB9akbeChmNhDdQpYzVzuYR7/43HGcoVfrFNAocg4lRoCTeM1e5o+/wBOCDExOgQkitdZpiH42cxaqkbZ5OP7fcLP0SEgVfiXbQafabrGAx99asFn+tN1CEgSr/e9zeCvir/nioXMbDXi7dsWEM/2dYA+qojrE+D7dFPwWUHe5lu2A3QIiBbp05eNYan8Tixy0mayTpLj+lKQe35h20uHAK9YC3xZLFdQlTGeguGm+SOHyTxw0eK6I+9tS4BRnPlLaWrpN3YdvSlCFXwJ4IboNz+EFBzL9oeOcrqJbUKAPnv4MIo5FxpNr38BuBDChDeG4kcdb6CWbRwYHaDfbrBW9I2iPwecCyF4NXwm06/TIaDa9CQDWSnrGMNmsfALxVJFRqvWIaBJ7FtXWuh/gEGo/W9VGOuFMZ/arYi3WguViKGxykL/W5zMoVoS6yRlFeCnLgGnxIRSJwn9HKpGzwq/SPeGJo9tZJhbyGBWDkbQ3wzadAu4Aw7RT9ZUVhumjmby6T8DO53aE6vxf49+NkXFaXjyW+irc6QZTp9KpIiNt/JfgeVhXCeDJxP5YtFKDnIso0WAsmlMlx5O6AoGs5FnO938/G4UTyBuM8UaC2MVM1BzqIHYOVosYJ4uZkWqgtnF71q4d2jj/jmGpw3mM59WnguVhxuE3bPRKrIELANTRB0fqJZ/AY6Dg1YKNicFGHaMqIJvKhjHfbRq1TlqPd9IA7eRT3Slrwj3/8SuAFeAK8AV8F8L+CvAAFe5r+tgXN8bAAAAAElFTkSuQmCC" alt="match"/><span>'.$row->trans_status.'</span></h6>';
                        }else{
                            $html .= '<h6 class="text-danger text-danger-label"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyRpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDcuMS1jMDAwIDc5LmRhYmFjYmIsIDIwMjEvMDQvMTQtMDA6Mzk6NDQgICAgICAgICI+IDxyZGY6UkRGIHhtbG5zOnJkZj0iaHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyI+IDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PSIiIHhtbG5zOnhtcD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bXA6Q3JlYXRvclRvb2w9IkFkb2JlIFBob3Rvc2hvcCAyMy4wIChXaW5kb3dzKSIgeG1wTU06SW5zdGFuY2VJRD0ieG1wLmlpZDo2RDE1MzAxRDI1NTcxMUVFOENCMjg4NzQ0RjU1OTA1MyIgeG1wTU06RG9jdW1lbnRJRD0ieG1wLmRpZDo2RDE1MzAxRTI1NTcxMUVFOENCMjg4NzQ0RjU1OTA1MyI+IDx4bXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ4bXAuaWlkOjZEMTUzMDFCMjU1NzExRUU4Q0IyODg3NDRGNTU5MDUzIiBzdFJlZjpkb2N1bWVudElEPSJ4bXAuZGlkOjZEMTUzMDFDMjU1NzExRUU4Q0IyODg3NDRGNTU5MDUzIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiA8P3hwYWNrZXQgZW5kPSJyIj8+cvKjuAAAA5hJREFUeNrsmVtIFUEYx/dYgRRYVkY3LAsryjIII83Ih8zSjB6ispv1FGQXiii6WFmPJRUV9VSQQkIPokeim9hNI3vJEArBsrKEMrEsMlDrP/A/+LEc19WdPSbsBz92Zs+e2fnvzH7zfbO+pvTFxmC2MGOQmyfAE+AJ8AQMrA3V3N5SMhfEgmjQCd6DOlADnoCq/0nAaJADtrDTwWwsWACyWH8NboCL4JeTm/scrsR7wEkQKc51gFrQAL6pe4AoEAPiTP9vAodAQahHYCQoAivEuUd8qnfA5x7+NxWkgWyQCCbwP8s5giEZgengIZjM+nNwGFT0sR0l5KwYlRq+P9/d9EJjwAvR+XywqB+dV3aXL3tg+sTzYYS5KaBCzPeD4IAGJ7AVnGd5JvC7JeA0n1jgyZ/R6H73gVssp1OU1ndgIvgk5up8l9Yl5ZXGg3YwCvzRNQKnRHmdiwtrNo/hYK+uKTRCNOznihrMorkwrbZoKxVcBrN7+P0eeMWyNgGZYr3It7juKNgFSsCaIL+vZAd3gnMW7VwQ0zZBh4BlPLZwserJ1IL0l+VikwjV+duifsmiHb9oJ02HgHk89haAVYJkUS/mE4w3dT6zF1f5lbGSvLcjAZN4rLNxbRXnecCqwUtT58tstPOGx1k6BETw2GzTkzwAM0CrOPeTT7PMZhvNInYakIQmytR2ICLVnnDZEdAm4n47toHvQwRj/Ta64nKwrQ8xl8FEyLGAQGgca9Pl3jQ5gDmgi/XrNkXEisTHsYBaHpN6uU65ylJRXwLego+M/aWIzRbtRFK0vLcjAeViXidaXLfK1PmnJm+UKPz7eot2MsAQlu/ryMhKeGMfo8ZnPVx3nMFYBd8Bs1VzXcjgKFilqYH1oFJXNFoINrE8BXxwyXslc9fCYK6dp8uNHhPlIhej0UIeO5luaktoGkQApubyCRc6f42jq2y33e2Wvixk+0G9GN4dGjuv8o3tLD8GV9zKiVPAb5av8sV1aioyzWW50U4E6kRAI3chWljPY4yf0I+OJzH4y2Fdje5CppOuCTCYMcUJF5dKF6lC5LUi+Atmaosxi5tflWJdKeWGQVMoNrak5ZJh4lwrRb4zurcWx4FpzA2Gi2t/gCNMM/tlPg1fKaOZv27kjoLdqVjA/aAvTm7u0/iZNZzTKYXTIYZTpourar3Rvb2uQoQOHTfV+X2gne+B3wiheZ+YPAGeAE+AJ8CR/RNgAHRNvGpsK/4FAAAAAElFTkSuQmCC" alt="error"/><span>'.$row->trans_status.'</span></h6>';
                        }
                    $html .= '</td>';
                $html .= '<tr>';
            $html .= '</table>';

            $resp = json_decode(@$row->response);

            if($row->response_type == "person_verify" || $row->response_type == "company_verify"){
                if((!is_null($resp)) && ($resp->status == true)){
                    $html .= '<table class="table trans-tbl" cellspacing="0" cellpadding="0" border="1">';
                        $paramArr = json_decode($row->response);
                        $paramArr = $paramArr->data;
                        unset($paramArr->trans_id);
                        unset($paramArr->request_id);
                        unset($paramArr->request_at);
                        $count = collect($paramArr)->filter()->count();
    
                        if($count == 0){
                            $html .= '<tr>';
                            $html .= '<td style="text-align:center;border-top:0px;">Error</td>';
                            $html .= '</tr>';
                        }else{
                            $html .= '<thead>';
                            $html .= '<tr>';
                    
                            foreach ($paramArr as $key => $val) {
                                if(@$val){
                                    $html .= '<th class="param-row-width trans-title" style="border-top:0px;">'.$key.'</th>';
                                }            
                            }
    
                            $html .= '</tr>';
                            $html .= '</thead>';
    
                            $html .= '<tbody>';
                            $html .= '<tr>';
                            foreach ($paramArr as $key1 => $val1) {
                                if(@$val1){
                                    $html .= '<td>'.$val1->result.'</td>';
                                }   
                            }
                            $html .= '</tr>';
                            $html .= '</tbody>';
                        }
                    $html .='</table>';
                }else{
                    $html .='<table class="tbl-err">';
                        $html .='<tr>';
                        $html .='<td>'.@$resp->message.'<td>';
                        $html .='</tr>';
                    $html .='</table>';
                }
            }else if($row->response_type == "person_info_pdf" || $row->response_type == "company_info_pdf"){
                if((!is_null($resp)) && ($resp->status == true)){
                    if(@$resp->data){
                        $base64Pdf = $resp->data;
                        $html .= '<div>';
                        $html .= '<iframe id="pdfFrame" src="data:application/pdf;base64,' . $base64Pdf . '" width="100%" height="600px"></iframe>';
                        $html .= '</div>';
                    }
                }else{
                    $html .='<table class="tbl-err">';
                        $html .='<tr>';
                        $html .='<td>'.@$resp->message.'<td>';
                        $html .='</tr>';
                    $html .='</table>';
                }

            }else if($row->response_type == "person_info_json" || $row->response_type == "company_info_json"){
                if((!is_null($resp)) && ($resp->status == true)){
                    $html .= '<table class="table trans-tbl" cellspacing="0" cellpadding="0" border="1">';
                        $paramArr = json_decode($row->response);
                        $paramArr = $paramArr->data;
                        unset($paramArr->trans_id);
                        unset($paramArr->request_id);
                        unset($paramArr->request_at);
                        $count = collect($paramArr)->filter()->count();
    
                        if($count == 0){
                            $html .= '<tr>';
                            $html .= '<td style="text-align:center;border-top:0px;">Error</td>';
                            $html .= '</tr>';
                        }else{
                            $html .= '<tbody>';
                            $html .= '<tr>';
                    
                            foreach ($paramArr as $key => $val) {
                                if(@$val){
                                    $html .= '<td>';
                                    // Main Table Start
                                    $html .= '<table class="horizontal-table" style="border:0px;">';
                                    $html .= '<thead>';
                                    $html .= '<tr>';
                                    $html .= '<th style="border-left:0px;">Name</th>
                                              <th>Id</th>
                                              <th>DOB</th>
                                              <th>Status</th>
                                              <th>Type</th>
                                              <th>Risk Score</th>
                                              <th style="border-right:0">Match Score</th>';
                                    $html .= '</tr>';
                                    $html .= '<tbody>';
                                    $html .= '<tr>';
                                    $html .= '<td style="border-left:0px;">'.$val->name.'</td>';
                                    $html .= '<td>'.$val->id.'</td>';
                                    $html .= '<td>'.@$val->dob[0].'</td>';
                                    $html .= '<td>'.$val->status.'</td>';
                                    $html .= '<td>'.$val->type.'</td>';
                                    $html .= '<td>'.$val->riskscore.'</td>';
                                    $html .= '<td style="border-right:0">'.$val->matchScore.'</td>';
                                    $html .= '</tr>';
                                    $html .= '</tbody>';
                                    $html .= '</table>';
                                    // end Main Table
                                    // vertical table start
                                    $html .= '<table class="vertical-table">';
                                    $html .= '<tbody>';
                                    $html .= '<tr>';
                                    $html .= '<td>';
                                    $html .= '<table class="sub-vertical-table">';
                                    $html .= '<thead>';
                                    $html .= '<tr>';
                                    $html .= '<th>Address:</th>';
                                    $html .= '</tr>';
                                    $html .= '</thead>';
                                    $html .= '<tbody>';
                                    $html .= '<tr>';
                                    $html .= '<td>';
                                    $html .= '<table class="horizontal-table">';
                                    $html .= '<thead>';
                                    $html .= '<tr>';
                                    $html .= '<th>Addr1</th>';
                                    $html .= '<th>Addr2</th>';
                                    $html .= '<th>City</th>';
                                    $html .= '<th>State/Province</th>';
                                    $html .= '<th>Postal Code</th>';
                                    $html .= '<th>Country Code</th>';
                                    $html .= '</tr>';
                                    $html .= '</thead>';
                                    $html .= '<tbody>';
                                    foreach($val as $addresses){
                                        $html .= '<tr>';
                                        $html .= '<td>' . $addresses->addr1 . '</td>';
                                        $html .= '<td>' . $addresses->addr2 . '</td>';
                                        $html .= '<td>' . $addresses->city . '</td>';
                                        $html .= '<td>' . $addresses->stateProv . '</td>';
                                        $html .= '<td>' . $addresses->postalCode . '</td>';
                                        $html .= '<td>' . $addresses->countryCode . '</td>';
                                        $html .= '</tr>';
                                    }
                                    $html .= '</tbody>';
                                    $html .= '</table>';
                                    $html .= '</td>';
                                    $html .= '</tr>';
                                    $html .= '</tbody>';
                                    $html .= '</table>';
                                    $html .= '</td>';
                                // dd($html);

                                }            
                            }
    
                            $html .= '</tr>';
                            $html .= '</thead>';
    
                            $html .= '<tbody>';
                            // $html .= '<tr>';
                            // foreach ($paramArr as $key1 => $val1) {
                            //     if(@$val1){
                            //         $html .= '<td>'.$val1->result.'</td>';
                            //     }   
                            // }
                            // $html .= '</tr>';
                            $html .= '</tbody>';
                        }
                    $html .='</table>';
                }else{
                    $html .='<table class="tbl-err">';
                        $html .='<tr>';
                        $html .='<td>'.@$resp->message.'<td>';
                        $html .='</tr>';
                    $html .='</table>';
                }
            }
            
            $html .= '<p class="sep-brdr"></p>';

            if((($pageNo == 1) && ($totPages > 1) && ($record == 3)) || ($res == 0 && $totPages != 1 && $record != 4) || ($totPages > 1 && $totTrans == $record)){

                $html .= '<table cellspacing="0" cellpadding="0" width="100%" border="0" class="page-no-tbl">';
                    $html .= '<tr>';
                    $html .= '<td><strong>Page No.</strong> '.$pageNo.' of '.$totPages.'</td>';
                    $html .= '</tr>';
                $html .= '</table>';
                
                $pageNo++;
                $newPage = 1;
            }

            if((count($getData) == $record) && ($totPages == 1)){
                $html .= '<table cellspacing="0" cellpadding="0" width="100%" border="0" class="page-no-tbl">';
                    $html .= '<tr>';
                    $html .= '<td><strong>Page No.</strong> '.$pageNo.' of '.$totPages.'</td>';
                    $html .= '</tr>';
                $html .= '</table>';
            }
        }
        return $html;
    }
}
 
?>